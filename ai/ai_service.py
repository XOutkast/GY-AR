from __future__ import annotations

import math
import os
from collections import defaultdict
from dataclasses import dataclass
from datetime import datetime, timezone
from pathlib import Path
from typing import Dict, List, Tuple

import numpy as np
import pymysql
from flask import Flask, jsonify, request

app = Flask(__name__)
PROJECT_ROOT = Path(__file__).resolve().parent.parent


def load_env_file(path: Path) -> None:
    if not path.is_file():
        return

    for raw_line in path.read_text(encoding="utf-8").splitlines():
        line = raw_line.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue

        key, value = line.split("=", 1)
        key = key.strip()
        value = value.strip().strip("\"'")
        os.environ.setdefault(key, value)


def env_value(name: str, default: str = "") -> str:
    value = os.getenv(name, "")
    return value if value else default


def required_env_value(name: str) -> str:
    value = env_value(name, "")
    if not value:
        raise RuntimeError(f"Missing required environment value: {name}")
    return value


def is_local_runtime() -> bool:
    forced_env = env_value("APP_ENV", "").lower()
    if forced_env in {"server"}:
        return False
    if forced_env in {"local"}:
        return True

    if forced_env in {"", "auto"}:
        return True

    return True


load_env_file(PROJECT_ROOT / ".env")


@dataclass
class VideoMeta:
    video_id: int
    category_id: int
    uploaded_at: datetime
    view_count: int
    like_count: int


def get_db_connection():
    # Skapa DB-anslutning för AI-tjänsten.
    prefix = "LOCAL_" if is_local_runtime() else "SERVER_"

    host = env_value("DB_HOST", env_value(f"{prefix}DB_HOST", ""))
    port_value = env_value("DB_PORT", env_value(f"{prefix}DB_PORT", ""))
    user = env_value("DB_USER", env_value(f"{prefix}DB_USER", ""))
    password = env_value("DB_PASS", env_value(f"{prefix}DB_PASS", ""))
    database = env_value("DB_NAME", env_value(f"{prefix}DB_NAME", ""))

    if not host:
        raise RuntimeError("Missing required environment value: DB_HOST")
    if not user:
        raise RuntimeError("Missing required environment value: DB_USER")
    if not database:
        raise RuntimeError("Missing required environment value: DB_NAME")

    connect_kwargs = {
        "host": host,
        "user": user,
        "password": password,
        "database": database,
        "charset": "utf8mb4",
        "cursorclass": pymysql.cursors.DictCursor,
        "autocommit": True,
    }

    if port_value:
        connect_kwargs["port"] = int(port_value)

    return pymysql.connect(**connect_kwargs)

def detect_watch_schema(conn) -> Dict[str, bool]:
    # Hämta watch_history-kolumner för schema-kompatibilitet.
    with conn.cursor() as cur:
        cur.execute(
            """
            SELECT COLUMN_NAME
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'watch_history'
            """
        )
        columns = {row["COLUMN_NAME"] for row in cur.fetchall()}

    return {
        "has_duration_seconds": "watch_duration_seconds" in columns,
        "has_total_duration": "total_video_duration" in columns,
        "has_completion": "completion_percentage" in columns,
        "has_watch_duration": "watch_duration" in columns,
    }

def fetch_active_videos(conn, max_videos: int) -> Tuple[List[VideoMeta], Dict[int, List[int]]]:
    # Hämta aktiva videor och taggar till ranking-steget.
    with conn.cursor() as cur:
        cur.execute(
            """
            SELECT id, category_id, uploaded_at, view_count, like_count
            FROM videos
            WHERE is_active = 1
            ORDER BY uploaded_at DESC
            LIMIT %s
            """,
            (max_videos,),
        )
        rows = cur.fetchall()

        if not rows:
            return [], {}

        video_ids = [int(r["id"]) for r in rows]
        placeholders = ",".join(["%s"] * len(video_ids))
        cur.execute(
            f"""
            SELECT vt.video_id, vt.tag_id
            FROM video_tags vt
            WHERE vt.video_id IN ({placeholders})
            """,
            video_ids,
        )
        tag_rows = cur.fetchall()

    tags_by_video: Dict[int, List[int]] = defaultdict(list)
    for row in tag_rows:
        tags_by_video[int(row["video_id"])].append(int(row["tag_id"]))

    videos = [
        VideoMeta(
            video_id=int(r["id"]),
            category_id=int(r["category_id"]),
            uploaded_at=r["uploaded_at"],
            view_count=int(r["view_count"] or 0),
            like_count=int(r["like_count"] or 0),
        )
        for r in rows
    ]

    return videos, tags_by_video


def fetch_watch_rows(conn, user_id: int | None, session_id: str | None, watch_schema: Dict[str, bool]):
    # Hämta tittsignaler för user eller gästsession.
    where_parts = []
    params = []
    if user_id:
        where_parts.append("wh.user_id = %s")
        params.append(user_id)
    if session_id:
        where_parts.append("wh.session_id = %s")
        params.append(session_id)
    if not where_parts:
        return []

    where_clause = " OR ".join(where_parts)

    completion_expr_parts: List[str] = []
    if watch_schema["has_completion"]:
        completion_expr_parts.append("wh.completion_percentage")
    if watch_schema["has_duration_seconds"] and watch_schema["has_total_duration"]:
        completion_expr_parts.append(
            "CASE WHEN wh.total_video_duration IS NOT NULL AND wh.total_video_duration > 0 "
            "THEN (wh.watch_duration_seconds / wh.total_video_duration) * 100 ELSE 0 END"
        )

    completion_expr = "COALESCE(" + ", ".join(completion_expr_parts) + ", 0)" if completion_expr_parts else "0"

    with conn.cursor() as cur:
        cur.execute(
            f"""
            SELECT wh.video_id, {completion_expr} AS completion, wh.watched_at
            FROM watch_history wh
            WHERE ({where_clause})
            ORDER BY wh.watched_at DESC
            LIMIT 2000
            """,
            params,
        )
        return cur.fetchall()


def fetch_user_interactions(conn, user_id: int | None):
    # Hämta likes/dislikes och sparade videor för användaren.
    if not user_id:
        return [], []

    with conn.cursor() as cur:
        cur.execute(
            """
            SELECT video_id, interaction_type, created_at
            FROM interactions
            WHERE user_id = %s
            """,
            (user_id,),
        )
        interactions = cur.fetchall()

        cur.execute(
            """
            SELECT video_id, saved_at
            FROM saved_videos
            WHERE user_id = %s
            """,
            (user_id,),
        )
        saved = cur.fetchall()

    return interactions, saved


def recency_weight(timestamp: datetime | None, half_life_days: float = 14.0) -> float:
    # Räkna tidsvikt så nya signaler får högre effekt.
    if timestamp is None:
        return 1.0

    now = datetime.now(timezone.utc)
    if timestamp.tzinfo is None:
        timestamp = timestamp.replace(tzinfo=timezone.utc)

    age_days = max(0.0, (now - timestamp).total_seconds() / 86400.0)
    return math.exp(-math.log(2) * age_days / max(1.0, half_life_days))


def build_direct_scores(watch_rows, interactions, saved):
    # Bygg direkta preferenspoäng från tittning och interaktioner.
    direct_scores: Dict[int, float] = defaultdict(float)
    consumed: set[int] = set()

    for row in watch_rows:
        video_id = int(row["video_id"])
        completion = float(row.get("completion") or 0)
        watched_at = row.get("watched_at")
        weight = recency_weight(watched_at, half_life_days=10.0)
        consumed.add(video_id)
        if completion >= 70:
            direct_scores[video_id] += 3.0 * weight
        elif completion >= 30:
            direct_scores[video_id] += 1.0 * weight
        else:
            direct_scores[video_id] -= 1.0 * weight

    for row in interactions:
        video_id = int(row["video_id"])
        created_at = row.get("created_at")
        weight = recency_weight(created_at, half_life_days=18.0)
        consumed.add(video_id)
        if row["interaction_type"] == "like":
            direct_scores[video_id] += 2.0 * weight
        else:
            direct_scores[video_id] -= 2.0 * weight

    for row in saved:
        video_id = int(row["video_id"])
        saved_at = row.get("saved_at")
        weight = recency_weight(saved_at, half_life_days=24.0)
        consumed.add(video_id)
        direct_scores[video_id] += 1.0 * weight

    return direct_scores, consumed


def get_hybrid_weights(signal_count: int, has_collaborative: bool) -> Tuple[float, float, float]:
    # Justera hybridvikter efter mangd signaldata.
    if signal_count < 5:
        return 0.10 if has_collaborative else 0.0, 0.35, 0.65
    if signal_count < 20:
        return 0.40 if has_collaborative else 0.0, 0.35, 0.35
    return (0.70 if has_collaborative else 0.0), 0.30, 0.15


def diversify_ranked_ids(ranked_ids: List[int], videos: List[VideoMeta], max_streak: int = 2) -> List[int]:
    # Minska för långa serier av samma kategori.
    if not ranked_ids:
        return []

    category_by_video = {v.video_id: v.category_id for v in videos}
    ordered: List[int] = []
    deferred: List[int] = []

    last_category = None
    streak = 0

    for video_id in ranked_ids:
        category_id = category_by_video.get(video_id)
        if category_id is None:
            ordered.append(video_id)
            continue

        if category_id == last_category and streak >= max_streak:
            deferred.append(video_id)
            continue

        ordered.append(video_id)
        if category_id == last_category:
            streak += 1
        else:
            last_category = category_id
            streak = 1

    if not deferred:
        return ordered

    for video_id in deferred:
        ordered.append(video_id)

    return ordered


def build_content_scores(videos, tags_by_video, direct_scores, consumed):
    # Bygg content-poäng utifrån kategori- och taggpreferenser.
    category_pref: Dict[int, float] = defaultdict(float)
    tag_pref: Dict[int, float] = defaultdict(float)

    video_by_id = {v.video_id: v for v in videos}

    for video_id, score in direct_scores.items():
        if score <= 0:
            continue
        video = video_by_id.get(video_id)
        if not video:
            continue
        category_pref[video.category_id] += score
        for tag_id in tags_by_video.get(video_id, []):
            tag_pref[tag_id] += score

    max_cat = max(category_pref.values()) if category_pref else 0
    max_tag = max(tag_pref.values()) if tag_pref else 0

    content_scores: Dict[int, float] = defaultdict(float)
    for video in videos:
        if video.video_id in consumed:
            continue

        cat_score = 0.0
        if max_cat > 0:
            cat_score = category_pref.get(video.category_id, 0.0) / max_cat

        tags = tags_by_video.get(video.video_id, [])
        tag_raw = sum(tag_pref.get(tag_id, 0.0) for tag_id in tags)
        tag_score = (tag_raw / max_tag) if max_tag > 0 else 0.0

        content_scores[video.video_id] = (0.6 * cat_score) + (0.4 * min(1.0, tag_score))

    return content_scores


def build_collaborative_scores(conn, target_user_id: int | None, consumed: set[int], watch_schema: Dict[str, bool]):
    # Bygg collaborative-poäng via liknande användare.
    if not target_user_id:
        return {}

    completion_expr_parts: List[str] = []
    if watch_schema["has_completion"]:
        completion_expr_parts.append("wh.completion_percentage")
    if watch_schema["has_duration_seconds"] and watch_schema["has_total_duration"]:
        completion_expr_parts.append(
            "CASE WHEN wh.total_video_duration IS NOT NULL AND wh.total_video_duration > 0 "
            "THEN (wh.watch_duration_seconds / wh.total_video_duration) * 100 ELSE 0 END"
        )

    completion_expr = "COALESCE(" + ", ".join(completion_expr_parts) + ", 0)" if completion_expr_parts else "0"

    with conn.cursor() as cur:
        cur.execute(
            f"""
            SELECT user_id, video_id, SUM(score) AS score
            FROM (
                SELECT wh.user_id, wh.video_id,
                    CASE
                        WHEN {completion_expr} >= 70 THEN 3
                        WHEN {completion_expr} >= 30 THEN 1
                        ELSE -1
                    END AS score
                FROM watch_history wh
                WHERE wh.user_id IS NOT NULL

                UNION ALL

                SELECT i.user_id, i.video_id,
                    CASE WHEN i.interaction_type = 'like' THEN 2 ELSE -2 END AS score
                FROM interactions i

                UNION ALL

                SELECT s.user_id, s.video_id, 1 AS score
                FROM saved_videos s
            ) signals
            GROUP BY user_id, video_id
            """
        )
        rows = cur.fetchall()

    if not rows:
        return {}

    users = sorted({int(r["user_id"]) for r in rows if r.get("user_id") is not None})
    videos = sorted({int(r["video_id"]) for r in rows})

    if target_user_id not in users:
        return {}

    user_index = {user_id: idx for idx, user_id in enumerate(users)}
    video_index = {video_id: idx for idx, video_id in enumerate(videos)}

    matrix = np.zeros((len(users), len(videos)), dtype=float)
    for r in rows:
        uid = int(r["user_id"])
        vid = int(r["video_id"])
        matrix[user_index[uid], video_index[vid]] = float(r["score"] or 0)

    target_vector = matrix[user_index[target_user_id]]
    target_norm = np.linalg.norm(target_vector)
    if target_norm == 0:
        return {}

    similarities = {}
    for uid in users:
        if uid == target_user_id:
            continue
        other = matrix[user_index[uid]]
        denom = target_norm * np.linalg.norm(other)
        if denom == 0:
            continue
        sim = float(np.dot(target_vector, other) / denom)
        if sim > 0:
            similarities[uid] = sim

    if not similarities:
        return {}

    collaborative_scores: Dict[int, float] = defaultdict(float)
    top_neighbors = sorted(similarities.items(), key=lambda x: x[1], reverse=True)[:20]

    for neighbor_id, sim in top_neighbors:
        neighbor_vector = matrix[user_index[neighbor_id]]
        for video_id, idx in video_index.items():
            if video_id in consumed:
                continue
            score = neighbor_vector[idx]
            if score > 0:
                collaborative_scores[video_id] += sim * score

    if not collaborative_scores:
        return {}

    max_value = max(collaborative_scores.values())
    if max_value <= 0:
        return {}

    return {video_id: val / max_value for video_id, val in collaborative_scores.items()}


def build_trending_scores(videos):
    # Bygg trendpoäng för fallback och cold-start.
    if not videos:
        return {}

    now = datetime.now(timezone.utc)
    max_views = max(v.view_count for v in videos) or 1
    max_likes = max(v.like_count for v in videos) or 1

    scores = {}
    for v in videos:
        views_norm = v.view_count / max_views
        likes_norm = v.like_count / max_likes
        uploaded_at = v.uploaded_at
        if uploaded_at is None:
            days_old = 0.0
        else:
            if uploaded_at.tzinfo is None:
                uploaded_at = uploaded_at.replace(tzinfo=timezone.utc)
            days_old = max(0.0, (now - uploaded_at).total_seconds() / 86400.0)
        recency = max(0.0, 1.0 - min(1.0, days_old / 30.0))
        scores[v.video_id] = (0.55 * views_norm) + (0.25 * likes_norm) + (0.20 * recency)
    return scores


def recommend_video_ids(user_id: int | None, session_id: str | None, limit: int, max_videos: int):
    # Kör hela hybrid-pipelinen och returnera rankade video-id:n.
    conn = get_db_connection()
    try:
        watch_schema = detect_watch_schema(conn)
        videos, tags_by_video = fetch_active_videos(conn, max_videos=max_videos)
        if not videos:
            return []

        watch_rows = fetch_watch_rows(conn, user_id=user_id, session_id=session_id, watch_schema=watch_schema)
        interactions, saved = fetch_user_interactions(conn, user_id=user_id)

        direct_scores, consumed = build_direct_scores(watch_rows, interactions, saved)
        content_scores = build_content_scores(videos, tags_by_video, direct_scores, consumed)
        collaborative_scores = build_collaborative_scores(conn, user_id, consumed, watch_schema=watch_schema)
        trending_scores = build_trending_scores(videos)
        signal_count = len(watch_rows) + len(interactions) + len(saved)
        collab_weight, content_weight, trend_weight = get_hybrid_weights(
            signal_count=signal_count,
            has_collaborative=bool(collaborative_scores),
        )

        final_scores: Dict[int, float] = defaultdict(float)
        for v in videos:
            vid = v.video_id
            if vid in consumed and len(videos) > limit:
                continue
            final_scores[vid] += collab_weight * collaborative_scores.get(vid, 0.0)
            final_scores[vid] += content_weight * content_scores.get(vid, 0.0)
            final_scores[vid] += trend_weight * trending_scores.get(vid, 0.0)

        ranked = [
            vid for vid, _ in sorted(final_scores.items(), key=lambda x: x[1], reverse=True)
        ]
        ranked = diversify_ranked_ids(ranked, videos, max_streak=2)

        if len(ranked) < limit:
            for vid, _ in sorted(trending_scores.items(), key=lambda x: x[1], reverse=True):
                if vid not in ranked:
                    ranked.append(vid)
                if len(ranked) >= limit:
                    break

        return ranked[:limit]
    finally:
        conn.close()


@app.post("/recommend")
def recommend():
    # Exponera rekommendations-endpoint till PHP-backend.
    payload = request.get_json(silent=True) or {}
    user_id = payload.get("user_id")
    session_id = payload.get("session_id")
    limit = int(payload.get("limit", 20))
    max_videos = int(payload.get("max_videos", 500))

    if user_id is not None:
        try:
            user_id = int(user_id)
        except (TypeError, ValueError):
            return jsonify({"success": False, "error": "Invalid user_id"}), 400

    try:
        ids = recommend_video_ids(user_id=user_id, session_id=session_id, limit=limit, max_videos=max_videos)
        return jsonify({"success": True, "video_ids": ids, "count": len(ids)})
    except Exception as exc:
        return jsonify({"success": False, "error": str(exc), "video_ids": []}), 500


@app.get("/health")
def health():
    # Exponera enkel health-check för driftkontroll.
    return jsonify({"status": "ok"})


if __name__ == "__main__":
    host = os.getenv("AI_HOST", "127.0.0.1")
    port = int(os.getenv("AI_PORT", "5001"))
    app.run(host=host, port=port, debug=False)
