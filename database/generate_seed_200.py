from __future__ import annotations

from collections import defaultdict
from pathlib import Path
from random import Random
import argparse


# Generera seed-data och skriv SQL-filer för reset- och append-läge.

RESET_OUTPUT = Path(__file__).with_name("test_data_200.sql")
APPEND_OUTPUT = Path(__file__).with_name("test_data_200_append.sql")
RNG = Random(20260312)


SAMPLE_VIDEO_URLS = [
    "https://storage.googleapis.com/gtv-videos-bucket/sample/BigBuckBunny.mp4",
    "https://storage.googleapis.com/gtv-videos-bucket/sample/ElephantsDream.mp4",
    "https://storage.googleapis.com/gtv-videos-bucket/sample/ForBiggerBlazes.mp4",
    "https://storage.googleapis.com/gtv-videos-bucket/sample/ForBiggerEscapes.mp4",
    "https://storage.googleapis.com/gtv-videos-bucket/sample/ForBiggerFun.mp4",
    "https://storage.googleapis.com/gtv-videos-bucket/sample/ForBiggerJoyrides.mp4",
    "https://storage.googleapis.com/gtv-videos-bucket/sample/ForBiggerMeltdowns.mp4",
    "https://storage.googleapis.com/gtv-videos-bucket/sample/Sintel.mp4",
    "https://storage.googleapis.com/gtv-videos-bucket/sample/SubaruOutbackOnStreetAndDirt.mp4",
    "https://storage.googleapis.com/gtv-videos-bucket/sample/TearsOfSteel.mp4",
]

CATEGORIES = [
    {
        "name": "Sport",
        "description": "Fotboll, basket, kondition och matchsnack",
        "tags": ["football", "training", "goals", "highlights", "matchday", "fitness"],
        "title_parts": [
            "matchvinnande mål",
            "träning före match",
            "snabba finter",
            "dagens highlights",
            "analys efter slutsignal",
        ],
        "description_parts": [
            "snabbt tempo och tydlig payoff",
            "kort breakdown med energi",
            "perfekt för fans av highlights",
            "visar progression direkt",
        ],
        "creators": [2, 8, 11],
    },
    {
        "name": "Gaming",
        "description": "Highlights, builds, meta och roliga gaming-klipp",
        "tags": ["gaming", "clutch", "fps", "fifa", "build", "ranked"],
        "title_parts": [
            "clutch i sista rundan",
            "meta loadout just nu",
            "bästa målen i matchen",
            "ranked comeback",
            "bygg snabbare med detta trick",
        ],
        "description_parts": [
            "gjord för spelare som gillar högt tempo",
            "kombinerar tips med payoff",
            "tydlig hook första tre sekunderna",
            "perfekt för repetitivt tittande",
        ],
        "creators": [3, 4, 12],
    },
    {
        "name": "Mat & Recept",
        "description": "Snabba recept, meal prep och smaktester",
        "tags": ["food", "recipe", "cooking", "mealprep", "snack", "kitchen"],
        "title_parts": [
            "middag på 15 minuter",
            "crispy snack hemma",
            "meal prep för veckan",
            "såsen som lyfter allt",
            "billig lunch som faktiskt är god",
        ],
        "description_parts": [
            "tydligt före och efter-resultat",
            "bra för användare som gillar how-to",
            "enkla steg och tydlig payoff",
            "kombinerar nytta med cravings",
        ],
        "creators": [7, 13],
    },
    {
        "name": "Comedy",
        "description": "Sketcher, POV-klipp, awkward moments och reaktioner",
        "tags": ["funny", "reaction", "pov", "awkward", "sketch", "meme"],
        "title_parts": [
            "när gruppchatten spårar",
            "POV: du sa fel namn",
            "reaktionen ingen var redo för",
            "awkward tystnad på jobbet",
            "sketchen som träffar för nära",
        ],
        "description_parts": [
            "kort setup och snabb punchline",
            "fungerar bra som binge-innehåll",
            "hög chans till repeat views",
            "tydligt meme-värde",
        ],
        "creators": [6, 14],
    },
    {
        "name": "Utbildning",
        "description": "Studietips, mini-förklaringar och snabba guider",
        "tags": ["tutorial", "study", "guide", "tips", "explainer", "productivity"],
        "title_parts": [
            "plugga smartare på 30 sekunder",
            "förklaring utan krångel",
            "snabb guide för nybörjare",
            "misstag du gör varje dag",
            "så blir du klar snabbare",
        ],
        "description_parts": [
            "byggd för retention med tydlig nytta",
            "förklarar ett problem snabbt",
            "bra för användare som sparar videor",
            "praktiskt innehåll med hög completion",
        ],
        "creators": [9, 15],
    },
    {
        "name": "Livsstil",
        "description": "Vardagsrutiner, self-care och day-in-the-life",
        "tags": ["lifestyle", "routine", "dayinlife", "wellness", "home", "morning"],
        "title_parts": [
            "morgonrutin som faktiskt håller",
            "day in my life med fullt schema",
            "saker som gjorde veckan bättre",
            "små vanor som sparar tid",
            "kvällsrutin för lugnare huvud",
        ],
        "description_parts": [
            "lugnt tempo med stark igenkänning",
            "visar realistiska vardagsmoment",
            "bra brygga mellan flera intressen",
            "socialt och lätt att relatera till",
        ],
        "creators": [10, 16],
    },
    {
        "name": "Djur",
        "description": "Husdjur, träning, djurklipp och naturögonblick",
        "tags": ["animals", "dog", "cat", "petcare", "cute", "training"],
        "title_parts": [
            "valpen lär sig nytt trick",
            "katten som äger vardagsrummet",
            "före och efter träningen",
            "det här ljudet får alltid reaktion",
            "sötaste ögonblicket idag",
        ],
        "description_parts": [
            "lätt att gilla och dela",
            "stark emotional payoff",
            "perfekt för mjukare rekommendationer",
            "bra för bred publik",
        ],
        "creators": [10, 17],
    },
    {
        "name": "Tech",
        "description": "Appar, gadgets, setup och digital produktivitet",
        "tags": ["tech", "apps", "setup", "productivity", "review", "gear"],
        "title_parts": [
            "appen jag faktiskt använder varje dag",
            "budget setup som känns premium",
            "gadget som sparar tid",
            "tre inställningar du borde ändra",
            "är den här prylen värd pengarna",
        ],
        "description_parts": [
            "mixar nytta med lätt köpintresse",
            "bra för sparningar och återbesök",
            "tydlig before-and-after känsla",
            "perfekt för användare som gillar tips",
        ],
        "creators": [15, 18],
    },
    {
        "name": "Resor",
        "description": "City guides, weekend trips och små reseögonblick",
        "tags": ["travel", "cityguide", "weekend", "budget", "foodie", "explore"],
        "title_parts": [
            "24 timmar i staden",
            "billig weekend med bra stops",
            "tre platser du inte ska missa",
            "reseklipp med bästa utsikten",
            "en dag som turist hemma",
        ],
        "description_parts": [
            "visuellt innehåll med tydlig progression",
            "bra kombination av inspiration och tips",
            "ger stark scroll-stopping effekt",
            "lätt att koppla till mat och livsstil",
        ],
        "creators": [16, 19],
    },
    {
        "name": "Fitness",
        "description": "Gym, mobility, löpning och korta träningspass",
        "tags": ["fitness", "gym", "mobility", "run", "workout", "recovery"],
        "title_parts": [
            "snabbt pass utan utrustning",
            "uppvärmning som gör skillnad",
            "gymhack jag önskar att jag kunde tidigare",
            "löpintervall för bättre flås",
            "återhämtning som faktiskt hjälper",
        ],
        "description_parts": [
            "bra för återkommande användare",
            "tydlig nytta direkt i första sekunden",
            "fungerar bra ihop med sport och livsstil",
            "praktiskt innehåll med hög sparpotential",
        ],
        "creators": [11, 20],
    },
]


USERS = [
    ("admin", "admin@daawasho.se", "Admin User", "Platform Administrator", "admin"),
    ("nils_svensson", "nils@example.se", "Nils Svensson", "Sport och matchsnack", "user"),
    ("tuva_andersson", "tuva@example.se", "Tuva Andersson", "Gaming och streamerklipp", "user"),
    ("erik_gaming", "erik@example.se", "Erik", "FIFA, FPS och highlights", "user"),
    ("sara_musik", "sara@example.se", "Sara M", "Creator account for mixed culture content", "user"),
    ("johan_comedy", "johan@example.se", "Johan", "Comedy och sketcher", "user"),
    ("lisa_food", "lisa@example.se", "Lisa Matlagning", "Snabba recept och food reviews", "user"),
    ("marcus_sport", "marcus@example.se", "Marcus", "Sport highlights och träning", "user"),
    ("emma_tutorial", "emma@example.se", "Emma", "Mini-guider och smarta tips", "user"),
    ("alex_allround", "alex@example.se", "Alex", "Blandat innehåll och bred smak", "user"),
    ("amina_fit", "amina@example.se", "Amina", "Fitness, rutiner och sport", "user"),
    ("leo_arcade", "leo@example.se", "Leo", "Competitive gaming och reactions", "user"),
    ("maya_kitchen", "maya@example.se", "Maya", "Mat, meal prep och köksknep", "user"),
    ("oskar_bits", "oskar@example.se", "Oskar", "Skämt, awkward humor och memes", "user"),
    ("elin_study", "elin@example.se", "Elin", "Studietips och digital ordning", "user"),
    ("yusuf_daily", "yusuf@example.se", "Yusuf", "Vardagsrutiner, resor och city clips", "user"),
    ("freja_pets", "freja@example.se", "Freja", "Husdjur och cute moments", "user"),
    ("noah_tech", "noah@example.se", "Noah", "Appar, setup och prylar", "user"),
    ("saga_travel", "saga@example.se", "Saga", "Resor och city guides", "user"),
    ("dante_move", "dante@example.se", "Dante", "Mobility, run club och gym", "user"),
]


PERSONAS = [
    {"user_id": 2, "primary": [1, 10], "secondary": [9, 6], "avoid": [2, 8]},
    {"user_id": 3, "primary": [2, 4], "secondary": [8, 7], "avoid": [3, 9]},
    {"user_id": 4, "primary": [2, 1], "secondary": [10, 8], "avoid": [6, 7]},
    {"user_id": 6, "primary": [4], "secondary": [2, 6], "avoid": [5]},
    {"user_id": 7, "primary": [3], "secondary": [6, 9], "avoid": [2]},
    {"user_id": 9, "primary": [5, 8], "secondary": [6, 10], "avoid": [4]},
    {"user_id": 10, "primary": [6, 9, 7], "secondary": [3, 8], "avoid": []},
    {"user_id": 11, "primary": [10, 1], "secondary": [6, 3], "avoid": [4]},
    {"user_id": 12, "primary": [2], "secondary": [4, 8], "avoid": [3, 7]},
    {"user_id": 13, "primary": [3, 6], "secondary": [9, 10], "avoid": [2]},
    {"user_id": 14, "primary": [4], "secondary": [6, 2], "avoid": [5]},
    {"user_id": 15, "primary": [5, 8], "secondary": [6, 9], "avoid": [4]},
    {"user_id": 16, "primary": [6, 9], "secondary": [3, 7], "avoid": [2]},
    {"user_id": 17, "primary": [7], "secondary": [6, 10], "avoid": [2]},
    {"user_id": 18, "primary": [8], "secondary": [5, 2], "avoid": [7]},
    {"user_id": 19, "primary": [9, 6], "secondary": [3, 8], "avoid": [2]},
    {"user_id": 20, "primary": [10], "secondary": [1, 6], "avoid": [4]},
]


def sql_quote(value: str) -> str:
    # Escapa strängvärden för säker SQL-generering.
    return "'" + value.replace("\\", "\\\\").replace("'", "''") + "'"


def make_slug(text: str) -> str:
    # Normalisera text till slug-format för stabila nycklar och URL-frön.
    return (
        text.lower()
        .replace(" ", "-")
        .replace("&", "och")
        .replace("å", "a")
        .replace("ä", "a")
        .replace("ö", "o")
    )


def emit_rows(lines: list[str], table_sql: str, rows: list[tuple[str, ...]]) -> None:
    # Lägg till INSERT-rader med korrekt avslutande komma eller semikolon.
    if not rows:
        return
    lines.append(table_sql)
    for index, row in enumerate(rows):
        suffix = "," if index < len(rows) - 1 else ";"
        lines.append("(" + ", ".join(row) + ")" + suffix)
    lines.append("")


def build_videos():
    # Bygg videosamling, taggkopplingar och kategoriindex för seedning.
    videos = []
    video_tags = []
    by_category = defaultdict(list)
    tag_lookup = {}
    tag_id = 1
    for category in CATEGORIES:
        for tag in category["tags"]:
            if tag not in tag_lookup:
                tag_lookup[tag] = tag_id
                tag_id += 1

    video_id = 1
    for category_index, category in enumerate(CATEGORIES, start=1):
        category_slug = make_slug(category["name"])
        for item_index in range(1, 21):
            creator_id = category["creators"][(item_index - 1) % len(category["creators"])]
            theme_a = category["title_parts"][(item_index - 1) % len(category["title_parts"])]
            theme_b = category["description_parts"][(item_index - 1) % len(category["description_parts"])]
            episode = f"#{item_index:02d}"
            title = f"{category['name']}: {theme_a} {episode}"
            description = f"{category['description']}. {theme_b}. Del {item_index} i en tydlig serie för att skapa återkommande tittande."
            video_url = SAMPLE_VIDEO_URLS[(video_id - 1) % len(SAMPLE_VIDEO_URLS)]
            thumbnail_url = f"https://picsum.photos/seed/daawasho-{category_slug}-{item_index:02d}/480/854"
            duration_seconds = 24 + ((video_id * 7) % 37)
            file_size_mb = round(4.8 + ((video_id * 11) % 73) / 10, 1)
            videos.append(
                {
                    "id": video_id,
                    "user_id": creator_id,
                    "category_id": category_index,
                    "title": title,
                    "description": description,
                    "video_url": video_url,
                    "thumbnail_url": thumbnail_url,
                    "duration_seconds": duration_seconds,
                    "file_size_mb": file_size_mb,
                }
            )
            base_tags = category["tags"][:2]
            third_tag = category["tags"][2 + ((item_index - 1) % (len(category["tags"]) - 2))]
            assigned_tags = [base_tags[0], base_tags[1], third_tag]
            if category_index in (1, 10):
                assigned_tags[1] = "fitness" if category_index == 1 else "training"
            if category_index in (5, 8):
                assigned_tags[1] = "productivity" if category_index == 5 else "apps"
            for tag_name in dict.fromkeys(assigned_tags):
                video_tags.append((video_id, tag_lookup[tag_name]))
            by_category[category_index].append(video_id)
            video_id += 1

    return videos, video_tags, by_category, tag_lookup


def sample_video_ids(pool: list[int], count: int) -> list[int]:
    # Välj unika video-id:n med reproducerbart urval.
    if count >= len(pool):
        return pool[:]
    return RNG.sample(pool, count)


def build_behavior(by_category: dict[int, list[int]], videos: list[dict]):
    # Skapa watch-, interaktions- och save-signaler för användare och gäster.
    duration_by_video = {video["id"]: video["duration_seconds"] for video in videos}
    watch_rows = []
    interaction_rows = []
    saved_rows = []

    for persona in PERSONAS:
        user_id = persona["user_id"]
        selected = []
        for category_id in persona["primary"]:
            selected.extend(sample_video_ids(by_category[category_id], 8))
        for category_id in persona["secondary"]:
            selected.extend(sample_video_ids(by_category[category_id], 4))
        for category_id in persona["avoid"]:
            selected.extend(sample_video_ids(by_category[category_id], 2))

        seen = set()
        deduped = []
        for video_id in selected:
            if video_id not in seen:
                seen.add(video_id)
                deduped.append(video_id)

        for order, video_id in enumerate(deduped, start=1):
            total = duration_by_video[video_id]
            category_id = ((video_id - 1) // 20) + 1
            if category_id in persona["primary"]:
                watch_seconds = max(8, int(total * (0.82 + (order % 4) * 0.04)))
                interaction_rows.append((user_id, video_id, "like"))
                if order % 3 == 0:
                    saved_rows.append((user_id, video_id))
            elif category_id in persona["secondary"]:
                watch_seconds = max(6, int(total * (0.56 + (order % 3) * 0.08)))
                if order % 2 == 0:
                    interaction_rows.append((user_id, video_id, "like"))
            else:
                watch_seconds = max(4, int(total * (0.16 + (order % 2) * 0.08)))
                if order % 2 == 1:
                    interaction_rows.append((user_id, video_id, "dislike"))

            watch_rows.append((user_id, video_id, min(total, watch_seconds), total))

    session_rows = []
    for guest_index in range(1, 13):
        session_id = f"guest_seed_{guest_index:02d}"
        focus_category = ((guest_index - 1) % len(CATEGORIES)) + 1
        bridge_category = (focus_category % len(CATEGORIES)) + 1
        picks = sample_video_ids(by_category[focus_category], 5) + sample_video_ids(by_category[bridge_category], 3)
        for offset, video_id in enumerate(picks, start=1):
            total = duration_by_video[video_id]
            ratio = 0.84 if offset <= 5 else 0.48
            watch_seconds = max(5, int(total * ratio))
            session_rows.append((session_id, video_id, min(total, watch_seconds), total))

    return watch_rows, interaction_rows, saved_rows, session_rows


def build_reset_sql(lines: list[str], users, categories, tag_lookup, videos, video_tags, watch_rows, interaction_value_rows, saved_value_rows, session_rows):
    # Bygg komplett reset-skript som tömmer tabeller och fyller all seed-data.
    lines.append("-- Ladda en rikare testdatabas med 200 videor för AI-demonstration.")
    lines.append("-- Anvander tio ateranvandbara sample-klipp och metadata/engagemang for att visa att rekommendationerna fungerar utan 200 unika videofiler.")
    lines.append("")
    lines.append("USE daawasho;")
    lines.append("")
    lines.append("SET FOREIGN_KEY_CHECKS = 0;")
    for table_name in [
        "video_tags",
        "saved_videos",
        "interactions",
        "watch_history",
        "videos",
        "tags",
        "categories",
        "users",
    ]:
        lines.append(f"TRUNCATE TABLE {table_name};")
    lines.append("SET FOREIGN_KEY_CHECKS = 1;")
    lines.append("")

    emit_rows(
        lines,
        "INSERT INTO users (username, email, password_hash, display_name, bio, role) VALUES",
        users,
    )

    category_rows = [
        (sql_quote(category["name"]), sql_quote(category["description"])) for category in categories
    ]
    emit_rows(lines, "INSERT INTO categories (name, description) VALUES", category_rows)

    tag_rows = [(sql_quote(tag_name), "0") for tag_name, _ in sorted(tag_lookup.items(), key=lambda item: item[1])]
    emit_rows(lines, "INSERT INTO tags (name, usage_count) VALUES", tag_rows)

    video_rows = [
        (
            str(video["user_id"]),
            str(video["category_id"]),
            sql_quote(video["title"]),
            sql_quote(video["description"]),
            sql_quote(video["video_url"]),
            sql_quote(video["thumbnail_url"]),
            str(video["duration_seconds"]),
            f"{video['file_size_mb']:.1f}",
        )
        for video in videos
    ]
    emit_rows(
        lines,
        "INSERT INTO videos (user_id, category_id, title, description, video_url, thumbnail_url, duration_seconds, file_size_mb) VALUES",
        video_rows,
    )

    tag_link_rows = [(str(video_id), str(tag_id)) for video_id, tag_id in video_tags]
    emit_rows(lines, "INSERT INTO video_tags (video_id, tag_id) VALUES", tag_link_rows)

    watch_value_rows = [
        (str(user_id), str(video_id), str(watch_seconds), str(total_seconds))
        for user_id, video_id, watch_seconds, total_seconds in watch_rows
    ]
    emit_rows(
        lines,
        "INSERT INTO watch_history (user_id, video_id, watch_duration_seconds, total_video_duration) VALUES",
        watch_value_rows,
    )

    session_watch_rows = [
        ("NULL", str(video_id), sql_quote(session_id), str(watch_seconds), str(total_seconds))
        for session_id, video_id, watch_seconds, total_seconds in session_rows
    ]
    emit_rows(
        lines,
        "INSERT INTO watch_history (user_id, video_id, session_id, watch_duration_seconds, total_video_duration) VALUES",
        session_watch_rows,
    )

    emit_rows(
        lines,
        "INSERT INTO interactions (user_id, video_id, interaction_type) VALUES",
        interaction_value_rows,
    )

    emit_rows(lines, "INSERT INTO saved_videos (user_id, video_id) VALUES", saved_value_rows)


def build_append_sql(lines: list[str], users, categories, tag_lookup, videos, video_tags, watch_rows, interaction_rows, saved_rows, session_rows):
    # Bygg append-skript som lägger till seed-data utan att radera befintligt innehåll.
    lines.append("-- Lagg till 200 demo-videor utan att radera befintlig data.")
    lines.append("-- Skriptet skapar saknade users, categories och tags och lagger sedan till demo-videor med kopplad watch-history, interaktioner och saves.")
    lines.append("")
    lines.append("USE daawasho;")
    lines.append("")
    lines.append("DROP TEMPORARY TABLE IF EXISTS seed_users;")
    lines.append("CREATE TEMPORARY TABLE seed_users (")
    lines.append("    username VARCHAR(50) PRIMARY KEY,")
    lines.append("    email VARCHAR(255) NOT NULL,")
    lines.append("    password_hash VARCHAR(255) NOT NULL,")
    lines.append("    display_name VARCHAR(100) NOT NULL,")
    lines.append("    bio TEXT NOT NULL,")
    lines.append("    role VARCHAR(20) NOT NULL")
    lines.append(");")
    emit_rows(lines, "INSERT INTO seed_users (username, email, password_hash, display_name, bio, role) VALUES", users)
    lines.append("INSERT INTO users (username, email, password_hash, display_name, bio, role)")
    lines.append("SELECT su.username, su.email, su.password_hash, su.display_name, su.bio, su.role")
    lines.append("FROM seed_users su")
    lines.append("ON DUPLICATE KEY UPDATE")
    lines.append("    display_name = VALUES(display_name),")
    lines.append("    bio = VALUES(bio),")
    lines.append("    role = VALUES(role);")
    lines.append("")

    lines.append("DROP TEMPORARY TABLE IF EXISTS seed_categories;")
    lines.append("CREATE TEMPORARY TABLE seed_categories (")
    lines.append("    name VARCHAR(100) PRIMARY KEY,")
    lines.append("    description TEXT NOT NULL")
    lines.append(");")
    category_rows = [(sql_quote(category["name"]), sql_quote(category["description"])) for category in categories]
    emit_rows(lines, "INSERT INTO seed_categories (name, description) VALUES", category_rows)
    lines.append("INSERT INTO categories (name, description)")
    lines.append("SELECT sc.name, sc.description")
    lines.append("FROM seed_categories sc")
    lines.append("ON DUPLICATE KEY UPDATE description = VALUES(description);")
    lines.append("")

    lines.append("DROP TEMPORARY TABLE IF EXISTS seed_tags;")
    lines.append("CREATE TEMPORARY TABLE seed_tags (")
    lines.append("    name VARCHAR(50) PRIMARY KEY")
    lines.append(");")
    tag_rows = [(sql_quote(tag_name),) for tag_name, _ in sorted(tag_lookup.items(), key=lambda item: item[1])]
    emit_rows(lines, "INSERT INTO seed_tags (name) VALUES", tag_rows)
    lines.append("INSERT INTO tags (name, usage_count)")
    lines.append("SELECT st.name, 0")
    lines.append("FROM seed_tags st")
    lines.append("ON DUPLICATE KEY UPDATE name = VALUES(name);")
    lines.append("")

    lines.append("DROP TEMPORARY TABLE IF EXISTS seed_videos;")
    lines.append("CREATE TEMPORARY TABLE seed_videos (")
    lines.append("    seed_video_key VARCHAR(64) PRIMARY KEY,")
    lines.append("    username VARCHAR(50) NOT NULL,")
    lines.append("    category_name VARCHAR(100) NOT NULL,")
    lines.append("    title VARCHAR(255) NOT NULL,")
    lines.append("    description TEXT NOT NULL,")
    lines.append("    video_url VARCHAR(500) NOT NULL,")
    lines.append("    thumbnail_url VARCHAR(500) NOT NULL,")
    lines.append("    duration_seconds INT NOT NULL,")
    lines.append("    file_size_mb DECIMAL(10,2) NOT NULL")
    lines.append(");")
    video_rows = []
    for video in videos:
        username = USERS[video["user_id"] - 1][0]
        category_name = CATEGORIES[video["category_id"] - 1]["name"]
        seed_key = f"seed200-{video['id']:03d}"
        video_rows.append(
            (
                sql_quote(seed_key),
                sql_quote(username),
                sql_quote(category_name),
                sql_quote(f"[Demo Seed 200] {video['title']}"),
                sql_quote(video["description"]),
                sql_quote(video["video_url"]),
                sql_quote(video["thumbnail_url"]),
                str(video["duration_seconds"]),
                f"{video['file_size_mb']:.1f}",
            )
        )
    emit_rows(
        lines,
        "INSERT INTO seed_videos (seed_video_key, username, category_name, title, description, video_url, thumbnail_url, duration_seconds, file_size_mb) VALUES",
        video_rows,
    )
    lines.append("INSERT INTO videos (user_id, category_id, title, description, video_url, thumbnail_url, duration_seconds, file_size_mb, is_active)")
    lines.append("SELECT u.id, c.id, sv.title, sv.description, sv.video_url, sv.thumbnail_url, sv.duration_seconds, sv.file_size_mb, 1")
    lines.append("FROM seed_videos sv")
    lines.append("JOIN users u ON u.username = sv.username")
    lines.append("JOIN categories c ON c.name = sv.category_name")
    lines.append("LEFT JOIN videos v ON v.title = sv.title AND v.video_url = sv.video_url")
    lines.append("WHERE v.id IS NULL;")
    lines.append("")

    lines.append("DROP TEMPORARY TABLE IF EXISTS seed_video_map;")
    lines.append("CREATE TEMPORARY TABLE seed_video_map AS")
    lines.append("SELECT sv.seed_video_key, v.id AS video_id")
    lines.append("FROM seed_videos sv")
    lines.append("JOIN videos v ON v.title = sv.title AND v.video_url = sv.video_url;")
    lines.append("")

    lines.append("DROP TEMPORARY TABLE IF EXISTS seed_video_tags;")
    lines.append("CREATE TEMPORARY TABLE seed_video_tags (")
    lines.append("    seed_video_key VARCHAR(64) NOT NULL,")
    lines.append("    tag_name VARCHAR(50) NOT NULL")
    lines.append(");")
    tag_link_rows = []
    tag_by_id = {tag_id: tag_name for tag_name, tag_id in tag_lookup.items()}
    for video_id, tag_id in video_tags:
        tag_link_rows.append((sql_quote(f"seed200-{video_id:03d}"), sql_quote(tag_by_id[tag_id])))
    emit_rows(lines, "INSERT INTO seed_video_tags (seed_video_key, tag_name) VALUES", tag_link_rows)
    lines.append("INSERT IGNORE INTO video_tags (video_id, tag_id)")
    lines.append("SELECT svm.video_id, t.id")
    lines.append("FROM seed_video_tags svt")
    lines.append("JOIN seed_video_map svm ON svm.seed_video_key = svt.seed_video_key")
    lines.append("JOIN tags t ON t.name = svt.tag_name;")
    lines.append("")

    lines.append("DROP TEMPORARY TABLE IF EXISTS seed_watch_history;")
    lines.append("CREATE TEMPORARY TABLE seed_watch_history (")
    lines.append("    username VARCHAR(50) NOT NULL,")
    lines.append("    seed_video_key VARCHAR(64) NOT NULL,")
    lines.append("    watch_duration_seconds INT NOT NULL,")
    lines.append("    total_video_duration INT NOT NULL")
    lines.append(");")
    watch_value_rows = []
    for user_id, video_id, watch_seconds, total_seconds in watch_rows:
        watch_value_rows.append(
            (
                sql_quote(USERS[user_id - 1][0]),
                sql_quote(f"seed200-{video_id:03d}"),
                str(watch_seconds),
                str(total_seconds),
            )
        )
    emit_rows(
        lines,
        "INSERT INTO seed_watch_history (username, seed_video_key, watch_duration_seconds, total_video_duration) VALUES",
        watch_value_rows,
    )
    lines.append("INSERT INTO watch_history (user_id, video_id, watch_duration_seconds, total_video_duration)")
    lines.append("SELECT u.id, svm.video_id, swh.watch_duration_seconds, swh.total_video_duration")
    lines.append("FROM seed_watch_history swh")
    lines.append("JOIN users u ON u.username = swh.username")
    lines.append("JOIN seed_video_map svm ON svm.seed_video_key = swh.seed_video_key")
    lines.append("LEFT JOIN watch_history wh ON wh.user_id = u.id")
    lines.append("    AND wh.video_id = svm.video_id")
    lines.append("    AND wh.watch_duration_seconds = swh.watch_duration_seconds")
    lines.append("    AND wh.total_video_duration = swh.total_video_duration")
    lines.append("WHERE wh.id IS NULL;")
    lines.append("")

    lines.append("DROP TEMPORARY TABLE IF EXISTS seed_session_watch_history;")
    lines.append("CREATE TEMPORARY TABLE seed_session_watch_history (")
    lines.append("    session_id VARCHAR(255) NOT NULL,")
    lines.append("    seed_video_key VARCHAR(64) NOT NULL,")
    lines.append("    watch_duration_seconds INT NOT NULL,")
    lines.append("    total_video_duration INT NOT NULL")
    lines.append(");")
    session_watch_rows = []
    for session_id, video_id, watch_seconds, total_seconds in session_rows:
        session_watch_rows.append(
            (
                sql_quote(session_id),
                sql_quote(f"seed200-{video_id:03d}"),
                str(watch_seconds),
                str(total_seconds),
            )
        )
    emit_rows(
        lines,
        "INSERT INTO seed_session_watch_history (session_id, seed_video_key, watch_duration_seconds, total_video_duration) VALUES",
        session_watch_rows,
    )
    lines.append("INSERT INTO watch_history (user_id, video_id, session_id, watch_duration_seconds, total_video_duration)")
    lines.append("SELECT NULL, svm.video_id, sswh.session_id, sswh.watch_duration_seconds, sswh.total_video_duration")
    lines.append("FROM seed_session_watch_history sswh")
    lines.append("JOIN seed_video_map svm ON svm.seed_video_key = sswh.seed_video_key")
    lines.append("LEFT JOIN watch_history wh ON wh.user_id IS NULL")
    lines.append("    AND wh.session_id = sswh.session_id")
    lines.append("    AND wh.video_id = svm.video_id")
    lines.append("    AND wh.watch_duration_seconds = sswh.watch_duration_seconds")
    lines.append("    AND wh.total_video_duration = sswh.total_video_duration")
    lines.append("WHERE wh.id IS NULL;")
    lines.append("")

    lines.append("DROP TEMPORARY TABLE IF EXISTS seed_interactions;")
    lines.append("CREATE TEMPORARY TABLE seed_interactions (")
    lines.append("    username VARCHAR(50) NOT NULL,")
    lines.append("    seed_video_key VARCHAR(64) NOT NULL,")
    lines.append("    interaction_type VARCHAR(20) NOT NULL")
    lines.append(");")
    interaction_value_rows = []
    for user_id, video_id, interaction_type in interaction_rows:
        interaction_value_rows.append(
            (
                sql_quote(USERS[user_id - 1][0]),
                sql_quote(f"seed200-{video_id:03d}"),
                sql_quote(interaction_type),
            )
        )
    emit_rows(lines, "INSERT INTO seed_interactions (username, seed_video_key, interaction_type) VALUES", interaction_value_rows)
    lines.append("INSERT IGNORE INTO interactions (user_id, video_id, interaction_type)")
    lines.append("SELECT u.id, svm.video_id, si.interaction_type")
    lines.append("FROM seed_interactions si")
    lines.append("JOIN users u ON u.username = si.username")
    lines.append("JOIN seed_video_map svm ON svm.seed_video_key = si.seed_video_key;")
    lines.append("")

    lines.append("DROP TEMPORARY TABLE IF EXISTS seed_saved_videos;")
    lines.append("CREATE TEMPORARY TABLE seed_saved_videos (")
    lines.append("    username VARCHAR(50) NOT NULL,")
    lines.append("    seed_video_key VARCHAR(64) NOT NULL")
    lines.append(");")
    saved_value_rows = []
    for user_id, video_id in saved_rows:
        saved_value_rows.append((sql_quote(USERS[user_id - 1][0]), sql_quote(f"seed200-{video_id:03d}")))
    emit_rows(lines, "INSERT INTO seed_saved_videos (username, seed_video_key) VALUES", saved_value_rows)
    lines.append("INSERT IGNORE INTO saved_videos (user_id, video_id)")
    lines.append("SELECT u.id, svm.video_id")
    lines.append("FROM seed_saved_videos ssv")
    lines.append("JOIN users u ON u.username = ssv.username")
    lines.append("JOIN seed_video_map svm ON svm.seed_video_key = ssv.seed_video_key;")
    lines.append("")


def main() -> None:
    # Läs argument, generera data och skriv valda SQL-utdatafiler.
    parser = argparse.ArgumentParser()
    parser.add_argument("--mode", choices=["reset", "append", "both"], default="both")
    args = parser.parse_args()

    videos, video_tags, by_category, tag_lookup = build_videos()
    watch_rows, interaction_rows, saved_rows, session_rows = build_behavior(by_category, videos)

    password_hash = "$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi"
    users = [
        (
            sql_quote(username),
            sql_quote(email),
            sql_quote(password_hash),
            sql_quote(display_name),
            sql_quote(bio),
            sql_quote(role),
        )
        for username, email, display_name, bio, role in USERS
    ]
    seen_interactions = set()
    deduped_interactions = []
    for row in interaction_rows:
        key = (row[0], row[1])
        if key not in seen_interactions:
            seen_interactions.add(key)
            deduped_interactions.append(row)

    interaction_value_rows = [
        (str(user_id), str(video_id), sql_quote(kind)) for user_id, video_id, kind in deduped_interactions
    ]

    seen_saved = set()
    deduped_saved = []
    for row in saved_rows:
        if row not in seen_saved:
            seen_saved.add(row)
            deduped_saved.append(row)

    saved_value_rows = [(str(user_id), str(video_id)) for user_id, video_id in deduped_saved]

    if args.mode in {"reset", "both"}:
        reset_lines: list[str] = []
        build_reset_sql(
            reset_lines,
            users,
            CATEGORIES,
            tag_lookup,
            videos,
            video_tags,
            watch_rows,
            interaction_value_rows,
            saved_value_rows,
            session_rows,
        )
        RESET_OUTPUT.write_text("\n".join(reset_lines), encoding="utf-8")
        print(f"Wrote {RESET_OUTPUT}")

    if args.mode in {"append", "both"}:
        append_lines: list[str] = []
        build_append_sql(
            append_lines,
            users,
            CATEGORIES,
            tag_lookup,
            videos,
            video_tags,
            watch_rows,
            deduped_interactions,
            deduped_saved,
            session_rows,
        )
        APPEND_OUTPUT.write_text("\n".join(append_lines), encoding="utf-8")
        print(f"Wrote {APPEND_OUTPUT}")

    print(f"Videos: {len(videos)}")
    print(f"Video tag links: {len(video_tags)}")
    print(f"User watch rows: {len(watch_rows)}")
    print(f"Guest watch rows: {len(session_rows)}")
    print(f"Interactions: {len(interaction_value_rows)}")
    print(f"Saved videos: {len(saved_value_rows)}")


if __name__ == "__main__":
    main()