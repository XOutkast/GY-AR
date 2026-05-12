// Hantera video-feeden med autoplay, navigering och tracking.

class VideoFeed {
  constructor() {
    this.currentVideoIndex = 0;
    this.videos = [];
    this.videoItems = [];
    this.videoElements = [];
    this.watchStartTimes = new Map();
    this.isLoggedIn = false;
    this.userId = null;
    this.sessionId = null;
    this.isMuted = true;
    this.touchStartY = 0;
    this.isTransitioning = false;
    this.wheelLocked = false;
    this.indicatorSyncRaf = null;
    this.selectedCategoryId = 0;
    this.startVideoId = 0;
    this.recommendationRefreshTimeout = null;
    this.recommendationRefreshInFlight = false;
    this.recommendationRefreshInterval = null;
    this.appBasePath = "";

    this.init();
  }

  init() {
    // Hämta initial data från PHP.
    if (window.APP_DATA) {
      this.isLoggedIn = window.APP_DATA.isLoggedIn;
      this.userId = window.APP_DATA.userId;
      this.sessionId = window.APP_DATA.sessionId;
      this.videos = window.APP_DATA.videos || [];
      this.selectedCategoryId =
        parseInt(window.APP_DATA.selectedCategoryId) || 0;
      this.startVideoId = parseInt(window.APP_DATA.startVideoId) || 0;
      this.appBasePath = window.APP_DATA.appBasePath || "";
    }

    // Hamta alla videoelement i feeden.
    this.videoItems = Array.from(document.querySelectorAll(".video-item"));
    this.videoElements = this.videoItems.map((item) =>
      item.querySelector(".video-player"),
    );

    // Forbered autoplay i olika webblasare.
    this.videoElements.forEach((video) => {
      video.muted = this.isMuted;
      video.playsInline = true;
    });

    // Koppla event listeners.
    this.setupEventListeners();

    // Visa och spela forsta videon.
    if (this.videoItems.length > 0) {
      if (this.startVideoId > 0) {
        const startIndex = this.videoElements.findIndex(
          (video) => parseInt(video.dataset.videoId) === this.startVideoId,
        );
        this.currentVideoIndex = startIndex >= 0 ? startIndex : 0;
      }

      this.showVideo(this.currentVideoIndex, false);
      this.ensureInitialAutoplay();
    }

    this.updateAudioButtons();

    window.addEventListener("resize", () => {
      this.syncAllProgressBarsToVideos();
      this.scheduleIndicatorSync();
    });

    window.addEventListener("pageshow", () => {
      this.tryPlayCurrentVideo();
    });

    document.addEventListener("visibilitychange", () => {
      if (!document.hidden) {
        this.tryPlayCurrentVideo();
        this.scheduleRecommendationRefresh("tab-visible", 200);
      }
    });

    this.recommendationRefreshInterval = window.setInterval(() => {
      if (!document.hidden) {
        this.scheduleRecommendationRefresh("interval", 100);
      }
    }, 30000);
  }

  getApiUrl(path) {
    const basePath =
      this.appBasePath && this.appBasePath !== "/"
        ? this.appBasePath.replace(/\/$/, "")
        : "";
    const normalizedPath = path.replace(/^\//, "");
    return `${basePath}/${normalizedPath}`;
  }

  setupEventListeners() {
    // Hantera klick pa action-knappar.
    document.querySelectorAll(".action-btn").forEach((btn) => {
      btn.addEventListener("click", (e) => {
        e.stopPropagation();
        this.handleActionClick(btn);
      });
    });

    // Byta play/pause vid klick pa video.
    this.videoElements.forEach((video) => {
      video.addEventListener("click", (e) => {
        const videoId = parseInt(video.dataset.videoId);
        if (video.paused) {
          this.playVideoElement(video, videoId);
        } else {
          this.pauseVideoElement(video, videoId);
        }
      });

      // Uppdatera progress-bar under uppspelning.
      video.addEventListener("timeupdate", () => {
        this.updateProgressBar(video);
      });

      video.addEventListener("loadedmetadata", () => {
        this.syncProgressBarToVideo(video);
        if (video === this.videoElements[this.currentVideoIndex]) {
          this.scheduleIndicatorSync();
        }
      });

      // Logga avslutad visning när videon tar slut.
      video.addEventListener("ended", () => {
        const videoId = parseInt(video.dataset.videoId);
        this.trackVideoEnd(videoId);
      });
    });

    // Stanga login-modal via knapp.
    const modal = document.getElementById("login-modal");
    if (modal) {
      const cancelBtn = modal.querySelector(".btn-secondary");
      if (cancelBtn) {
        cancelBtn.addEventListener("click", () => {
          modal.style.display = "none";
        });
      }

      // Stanga modal vid klick utanfor.
      modal.addEventListener("click", (e) => {
        if (e.target === modal) {
          modal.style.display = "none";
        }
      });
    }

    // Styra videon med tangentbord.
    document.addEventListener("keydown", (e) => {
      if (e.key === "ArrowUp") {
        e.preventDefault();
        this.scrollToPreviousVideo();
      } else if (e.key === "ArrowDown") {
        e.preventDefault();
        this.scrollToNextVideo();
      } else if (e.key === " ") {
        e.preventDefault();
        const currentVideo = this.videoElements[this.currentVideoIndex];
        if (currentVideo) {
          if (currentVideo.paused) {
            currentVideo.play();
          } else {
            currentVideo.pause();
          }
        }
      }
    });

    // Byta video med mushjul pa desktop.
    const feedContainer = document.getElementById("feedContainer");
    if (feedContainer) {
      feedContainer.addEventListener(
        "wheel",
        (e) => {
          e.preventDefault();

          if (this.wheelLocked || Math.abs(e.deltaY) < 20) {
            return;
          }

          this.wheelLocked = true;
          if (e.deltaY > 0) {
            this.scrollToNextVideo();
          } else {
            this.scrollToPreviousVideo();
          }

          setTimeout(() => {
            this.wheelLocked = false;
          }, 260);
        },
        { passive: false },
      );

      // Byta video med swipe pa mobil.
      feedContainer.addEventListener(
        "touchstart",
        (e) => {
          this.touchStartY = e.changedTouches[0].clientY;
        },
        { passive: true },
      );

      feedContainer.addEventListener(
        "touchend",
        (e) => {
          const touchEndY = e.changedTouches[0].clientY;
          const deltaY = this.touchStartY - touchEndY;

          if (Math.abs(deltaY) < 40) {
            return;
          }

          if (deltaY > 0) {
            this.scrollToNextVideo();
          } else {
            this.scrollToPreviousVideo();
          }
        },
        { passive: true },
      );
    }

    const upIndicator = document.querySelector(".scroll-up");
    const downIndicator = document.querySelector(".scroll-down");

    if (upIndicator) {
      upIndicator.addEventListener("click", () => this.scrollToPreviousVideo());
    }

    if (downIndicator) {
      downIndicator.addEventListener("click", () => this.scrollToNextVideo());
    }

    const flushTracking = () => this.flushCurrentWatchTracking();
    window.addEventListener("pagehide", flushTracking);
    window.addEventListener("beforeunload", flushTracking);
  }

  playVideoElement(video, videoId) {
    const attemptPlay = () => {
      video.play().catch((err) => {
        console.log("Auto-play blocked:", err);
      });
    };

    if (video.readyState < 2) {
      video.addEventListener("canplay", attemptPlay, { once: true });
    }

    attemptPlay();

    // Starta titt-timer för aktiv video.
    this.startWatchTimer(videoId);

    // Uppdatera ikon för play/pause.
    const videoItem = video.closest(".video-item");
    const playPauseBtn = videoItem.querySelector(".play-pause-btn");
    if (playPauseBtn) {
      playPauseBtn.dataset.state = "playing";
    }

    this.syncProgressBarToVideo(video);
  }

  tryPlayCurrentVideo() {
    const currentVideo = this.videoElements[this.currentVideoIndex];
    if (!currentVideo) {
      return;
    }

    currentVideo.muted = this.isMuted;
    const currentVideoId = parseInt(currentVideo.dataset.videoId);
    this.playVideoElement(currentVideo, currentVideoId);
  }

  ensureInitialAutoplay() {
    this.tryPlayCurrentVideo();

    setTimeout(() => this.tryPlayCurrentVideo(), 150);
    setTimeout(() => this.tryPlayCurrentVideo(), 500);

    const unlockAutoplay = () => {
      this.tryPlayCurrentVideo();
      document.removeEventListener("touchstart", unlockAutoplay, true);
      document.removeEventListener("pointerdown", unlockAutoplay, true);
      document.removeEventListener("keydown", unlockAutoplay, true);
    };

    document.addEventListener("touchstart", unlockAutoplay, true);
    document.addEventListener("pointerdown", unlockAutoplay, true);
    document.addEventListener("keydown", unlockAutoplay, true);
  }

  pauseVideoElement(video, videoId) {
    video.pause();

    // Stoppa titt-timer för video.
    this.stopWatchTimer(videoId);

    // Uppdatera ikon för play/pause.
    const videoItem = video.closest(".video-item");
    const playPauseBtn = videoItem.querySelector(".play-pause-btn");
    if (playPauseBtn) {
      playPauseBtn.dataset.state = "paused";
    }
  }

  updateSlidePositions() {
    this.videoItems.forEach((item, index) => {
      const offset = index - this.currentVideoIndex;
      const translateY = offset * 100;
      item.style.transform = `translate3d(0, ${translateY}%, 0)`;
      item.classList.toggle("is-active", offset === 0);
    });

    const upIndicator = document.querySelector(".scroll-up");
    const downIndicator = document.querySelector(".scroll-down");

    if (upIndicator) {
      upIndicator.style.display = this.currentVideoIndex > 0 ? "flex" : "none";
    }

    if (downIndicator) {
      downIndicator.style.display =
        this.currentVideoIndex < this.videoItems.length - 1 ? "flex" : "none";
    }

    this.syncAllProgressBarsToVideos();
    this.scheduleIndicatorSync();
  }

  scheduleIndicatorSync() {
    if (this.indicatorSyncRaf) {
      cancelAnimationFrame(this.indicatorSyncRaf);
    }

    this.indicatorSyncRaf = requestAnimationFrame(() => {
      this.indicatorSyncRaf = requestAnimationFrame(() => {
        this.syncScrollIndicatorsToCurrentVideo();
      });
    });
  }

  showVideo(index, smooth = true) {
    if (
      this.isTransitioning ||
      index < 0 ||
      index >= this.videoElements.length ||
      index === this.currentVideoIndex
    ) {
      if (!smooth && index === this.currentVideoIndex) {
        this.updateSlidePositions();
        const currentVideo = this.videoElements[this.currentVideoIndex];
        const currentVideoId = parseInt(currentVideo.dataset.videoId);
        this.playVideoElement(currentVideo, currentVideoId);
      }
      return;
    }

    this.isTransitioning = smooth;

    const currentVideo = this.videoElements[this.currentVideoIndex];
    const currentVideoId = parseInt(currentVideo.dataset.videoId);
    this.pauseVideoElement(currentVideo, currentVideoId);

    this.currentVideoIndex = index;
    this.updateSlidePositions();

    const nextVideo = this.videoElements[this.currentVideoIndex];
    const nextVideoId = parseInt(nextVideo.dataset.videoId);
    nextVideo.muted = this.isMuted;
    nextVideo.currentTime = 0;
    this.playVideoElement(nextVideo, nextVideoId);

    if (smooth) {
      setTimeout(() => {
        this.isTransitioning = false;
      }, 360);
    }
  }

  startWatchTimer(videoId) {
    // Spara starttid för tittning.
    this.watchStartTimes.set(videoId, Date.now());
  }

  stopWatchTimer(videoId) {
    this.trackWatchTime(videoId, true);
  }

  async trackWatchTime(videoId, isFinal = false) {
    const startTime = this.watchStartTimes.get(videoId);
    if (!startTime) return;

    const watchDuration = Math.floor((Date.now() - startTime) / 1000); // sekunder

    if (watchDuration < 1) return; // hoppa över visningar under en sekund

    if (isFinal) {
      this.watchStartTimes.delete(videoId);
    }

    // Räkna ut completion baserat på videons längd.
    const videoElement = Array.from(this.videoElements).find(
      (v) => parseInt(v.dataset.videoId) === videoId,
    );
    let completionPercentage = 0;
    const totalVideoDuration = videoElement?.duration
      ? Math.max(1, Math.floor(videoElement.duration))
      : Math.max(1, watchDuration);

    if (videoElement && videoElement.duration) {
      completionPercentage = Math.min(
        100,
        Math.floor((videoElement.currentTime / videoElement.duration) * 100),
      );
    }

    try {
      const response = await fetch(
        this.getApiUrl("backend/api/watch_tracking.php"),
        {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
          },
          body: JSON.stringify({
            video_id: videoId,
            watch_duration: watchDuration,
            total_video_duration: totalVideoDuration,
            completion_percentage: completionPercentage,
            session_id: this.sessionId,
            is_final: isFinal,
          }),
        },
      );

      const result = await response.json();

      if (result.success && !isFinal) {
        this.watchStartTimes.set(videoId, Date.now());
      }
    } catch (error) {
      console.error("Watch tracking failed:", error);
    }
  }

  flushCurrentWatchTracking() {
    const currentVideo = this.videoElements[this.currentVideoIndex];
    if (!currentVideo) {
      return;
    }

    const videoId = parseInt(currentVideo.dataset.videoId);
    const startTime = this.watchStartTimes.get(videoId);
    if (!startTime) {
      return;
    }

    const watchDuration = Math.floor((Date.now() - startTime) / 1000);
    if (watchDuration < 1) {
      return;
    }

    let completionPercentage = 0;
    const totalVideoDuration = currentVideo.duration
      ? Math.max(1, Math.floor(currentVideo.duration))
      : Math.max(1, watchDuration);
    if (currentVideo.duration) {
      completionPercentage = Math.min(
        100,
        Math.floor((currentVideo.currentTime / currentVideo.duration) * 100),
      );
    }

    const payload = JSON.stringify({
      video_id: videoId,
      watch_duration: watchDuration,
      total_video_duration: totalVideoDuration,
      completion_percentage: completionPercentage,
      session_id: this.sessionId,
      is_final: true,
    });

    if (navigator.sendBeacon) {
      const blob = new Blob([payload], { type: "application/json" });
      navigator.sendBeacon(
        this.getApiUrl("backend/api/watch_tracking.php"),
        blob,
      );
      this.watchStartTimes.delete(videoId);
      return;
    }

    this.trackWatchTime(videoId, true);
  }

  trackVideoEnd(videoId) {
    // Logga en komplett visning och trigga refresh.
    this.trackWatchTime(videoId, true);
    this.scheduleRecommendationRefresh("watch-end", 800);
  }

  scheduleRecommendationRefresh(reason = "manual", delayMs = 900) {
    if (this.recommendationRefreshTimeout) {
      clearTimeout(this.recommendationRefreshTimeout);
    }

    this.recommendationRefreshTimeout = setTimeout(() => {
      this.refreshRecommendations(reason);
    }, delayMs);
  }

  async refreshRecommendations(reason = "manual") {
    if (this.recommendationRefreshInFlight || this.videoItems.length === 0) {
      return;
    }

    this.recommendationRefreshInFlight = true;

    try {
      const params = new URLSearchParams();
      params.set("limit", String(this.videoItems.length));
      if (this.selectedCategoryId > 0) {
        params.set("category_id", String(this.selectedCategoryId));
      }

      const response = await fetch(
        `${this.getApiUrl("backend/api/recommendations.php")}?${params.toString()}`,
      );
      const result = await response.json();

      if (!result?.success || !Array.isArray(result.video_ids)) {
        return;
      }

      this.applyRecommendationOrder(result.video_ids);
    } catch (error) {
      console.error("Recommendation refresh failed:", error, reason);
    } finally {
      this.recommendationRefreshInFlight = false;
    }
  }

  applyRecommendationOrder(videoIds) {
    if (!Array.isArray(videoIds) || videoIds.length === 0) {
      return;
    }

    const feedContainer = document.getElementById("feedContainer");
    if (!feedContainer) {
      return;
    }

    const currentVideo = this.videoElements[this.currentVideoIndex];
    const currentVideoId = currentVideo
      ? parseInt(currentVideo.dataset.videoId)
      : null;

    const itemById = new Map(
      this.videoItems.map((item) => [parseInt(item.dataset.videoId), item]),
    );

    const orderedItems = [];
    videoIds.forEach((videoId) => {
      const item = itemById.get(parseInt(videoId));
      if (item) {
        orderedItems.push(item);
      }
    });

    this.videoItems.forEach((item) => {
      if (!orderedItems.includes(item)) {
        orderedItems.push(item);
      }
    });

    orderedItems.forEach((item, index) => {
      item.dataset.index = String(index);
      feedContainer.appendChild(item);
    });

    this.videoItems = orderedItems;
    this.videoElements = this.videoItems.map((item) =>
      item.querySelector(".video-player"),
    );

    if (currentVideoId !== null) {
      const nextIndex = this.videoElements.findIndex(
        (video) => parseInt(video.dataset.videoId) === currentVideoId,
      );
      if (nextIndex >= 0) {
        this.currentVideoIndex = nextIndex;
      }
    }

    this.updateSlidePositions();
  }

  updateProgressBar(video) {
    const videoItem = video.closest(".video-item");
    const progressContainer = videoItem.querySelector(".video-progress");
    const progressBar = videoItem.querySelector(".progress-bar");

    if (progressContainer) {
      this.syncProgressBarToVideo(video);
    }

    if (progressBar && video.duration) {
      const progress = (video.currentTime / video.duration) * 100;
      progressBar.style.width = `${progress}%`;
    }
  }

  getRenderedVideoBounds(video) {
    const videoRect = video.getBoundingClientRect();
    const containerWidth = videoRect.width;
    const containerHeight = videoRect.height;

    let renderedWidth = containerWidth;
    let renderedHeight = containerHeight;
    let renderedLeft = videoRect.left;
    let renderedTop = videoRect.top;

    if (video.videoWidth > 0 && video.videoHeight > 0) {
      const videoAspect = video.videoWidth / video.videoHeight;
      const containerAspect = containerWidth / containerHeight;

      if (containerAspect > videoAspect) {
        renderedHeight = containerHeight;
        renderedWidth = renderedHeight * videoAspect;
        renderedLeft = videoRect.left + (containerWidth - renderedWidth) / 2;
        renderedTop = videoRect.top;
      } else {
        renderedWidth = containerWidth;
        renderedHeight = renderedWidth / videoAspect;
        renderedLeft = videoRect.left;
        renderedTop = videoRect.top + (containerHeight - renderedHeight) / 2;
      }
    }

    return {
      left: renderedLeft,
      top: renderedTop,
      width: renderedWidth,
      height: renderedHeight,
      right: renderedLeft + renderedWidth,
      bottom: renderedTop + renderedHeight,
    };
  }

  syncProgressBarToVideo(video) {
    const videoItem = video.closest(".video-item");
    const progressContainer = videoItem?.querySelector(".video-progress");

    if (!videoItem || !progressContainer) {
      return;
    }

    const itemRect = videoItem.getBoundingClientRect();
    const rendered = this.getRenderedVideoBounds(video);
    const horizontalInset = 8;
    const bottomInset = 8;
    const width = Math.max(0, rendered.width - horizontalInset * 2);
    const left = Math.max(0, rendered.left - itemRect.left + horizontalInset);
    const bottom = Math.max(0, itemRect.bottom - rendered.bottom + bottomInset);

    progressContainer.style.width = `${width}px`;
    progressContainer.style.left = `${left}px`;
    progressContainer.style.bottom = `${bottom}px`;
  }

  syncScrollIndicatorsToCurrentVideo() {
    const currentVideo = this.videoElements[this.currentVideoIndex];
    if (!currentVideo) {
      return;
    }

    const upIndicator = document.querySelector(".scroll-up");
    const downIndicator = document.querySelector(".scroll-down");
    if (!upIndicator || !downIndicator) {
      return;
    }

    // Vanta pa videons riktiga storlek innan pilarna placeras.
    if (!currentVideo.videoWidth || !currentVideo.videoHeight) {
      upIndicator.style.visibility = "hidden";
      downIndicator.style.visibility = "hidden";
      return;
    }

    const rendered = this.getRenderedVideoBounds(currentVideo);
    const sideMargin = 10;
    const viewportPadding = 8;

    const indicatorWidth = upIndicator.offsetWidth || 48;
    const indicatorHeight = upIndicator.offsetHeight || 48;

    let left = rendered.right + sideMargin;
    const maxLeft = window.innerWidth - indicatorWidth - viewportPadding;
    left = Math.min(Math.max(viewportPadding, left), maxLeft);

    // Halla pilarna stabila lodratt och forankra dem vid aktiv video.
    const centerY = window.innerHeight / 2;
    const gap = 12;
    const maxTop = window.innerHeight - indicatorHeight - viewportPadding;

    let upTop = centerY - indicatorHeight - gap;
    let downTop = centerY + gap;

    if (upTop < viewportPadding) {
      const shift = viewportPadding - upTop;
      upTop += shift;
      downTop += shift;
    }

    if (downTop > maxTop) {
      const shift = downTop - maxTop;
      upTop -= shift;
      downTop -= shift;
    }

    upTop = Math.max(viewportPadding, Math.min(maxTop, upTop));
    downTop = Math.max(viewportPadding, Math.min(maxTop, downTop));

    const minDownTop = upTop + indicatorHeight + gap;
    if (downTop < minDownTop) {
      downTop = Math.min(maxTop, minDownTop);
    }

    upIndicator.style.left = `${left}px`;
    downIndicator.style.left = `${left}px`;
    upIndicator.style.top = `${upTop}px`;
    downIndicator.style.top = `${downTop}px`;
    upIndicator.style.visibility = "visible";
    downIndicator.style.visibility = "visible";
  }

  syncAllProgressBarsToVideos() {
    this.videoElements.forEach((video) => this.syncProgressBarToVideo(video));
  }

  handleActionClick(btn) {
    const action = btn.dataset.action;
    const videoId = parseInt(btn.dataset.videoId);
    const requiresLogin = btn.dataset.requiresLogin === "true";

    // Kräva login för knappar som behöver konto.
    if (requiresLogin && !this.isLoggedIn) {
      this.showLoginModal();
      return;
    }

    // Köra vald action för knappen.
    switch (action) {
      case "like":
        this.toggleLike(videoId, btn);
        break;
      case "dislike":
        this.toggleDislike(videoId, btn);
        break;
      case "save":
        this.toggleSave(videoId, btn);
        break;
      case "share":
        this.shareVideo(videoId);
        break;
      case "audio":
        this.toggleAudio();
        break;
    }
  }

  toggleAudio() {
    this.isMuted = !this.isMuted;
    this.videoElements.forEach((video) => {
      video.muted = this.isMuted;
    });
    this.updateAudioButtons();
  }

  updateAudioButtons() {
    const isMuted = this.isMuted;
    document.querySelectorAll(".audio-btn").forEach((btn) => {
      const onIcon = btn.querySelector(".audio-on-icon");
      const offIcon = btn.querySelector(".audio-off-icon");
      const label = btn.querySelector(".audio-label");

      if (onIcon) {
        onIcon.style.display = isMuted ? "none" : "block";
      }
      if (offIcon) {
        offIcon.style.display = isMuted ? "block" : "none";
      }
      if (label) {
        label.textContent = isMuted ? "Ljud av" : "Ljud på";
      }
    });
  }

  triggerActionFeedback(btn) {
    if (!btn) return;
    // Undvik forced reflow genom att använda rAF och enbart toggla klasser.
    btn.classList.remove("feedback-pop");
    requestAnimationFrame(() => {
      requestAnimationFrame(() => {
        btn.classList.add("feedback-pop");
        setTimeout(() => btn.classList.remove("feedback-pop"), 250);
      });
    });
  }

  async toggleLike(videoId, btn) {
    const isActive = btn.classList.contains("active");
    const newState = !isActive;

    try {
      const response = await fetch(
        this.getApiUrl("backend/api/interactions.php"),
        {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
          },
          body: JSON.stringify({
            video_id: videoId,
            action: "like",
            state: newState,
          }),
        },
      );

      const result = await response.json();

      if (result.success) {
        // Uppdatera knappstatus i UI.
        btn.classList.toggle("active");
        this.triggerActionFeedback(btn);

        // Uppdatera raknaren pa knappen.
        const countEl = btn.querySelector(".action-count");
        if (countEl) {
          const currentCount = parseInt(countEl.textContent) || 0;
          const nextCount = newState
            ? currentCount + 1
            : Math.max(0, currentCount - 1);
          countEl.textContent = nextCount;
        }

        // Ta bort dislike när like aktiveras.
        if (newState) {
          const videoItem = btn.closest(".video-item");
          const dislikeBtn = videoItem.querySelector('[data-action="dislike"]');
          if (dislikeBtn && dislikeBtn.classList.contains("active")) {
            dislikeBtn.classList.remove("active");
            this.triggerActionFeedback(dislikeBtn);
          }
        }

        this.scheduleRecommendationRefresh("like", 700);
      }
    } catch (error) {
      console.error("Like action failed:", error);
    }
  }

  async toggleDislike(videoId, btn) {
    const isActive = btn.classList.contains("active");
    const newState = !isActive;

    try {
      const response = await fetch(
        this.getApiUrl("backend/api/interactions.php"),
        {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
          },
          body: JSON.stringify({
            video_id: videoId,
            action: "dislike",
            state: newState,
          }),
        },
      );

      const result = await response.json();

      if (result.success) {
        // Uppdatera knappstatus i UI.
        btn.classList.toggle("active");
        this.triggerActionFeedback(btn);

        // Ta bort like när dislike aktiveras.
        if (newState) {
          const videoItem = btn.closest(".video-item");
          const likeBtn = videoItem.querySelector('[data-action="like"]');
          if (likeBtn && likeBtn.classList.contains("active")) {
            likeBtn.classList.remove("active");
            this.triggerActionFeedback(likeBtn);
            const countEl = likeBtn.querySelector(".action-count");
            if (countEl) {
              const currentCount = parseInt(countEl.textContent) || 0;
              countEl.textContent = Math.max(0, currentCount - 1);
            }
          }
        }

        this.scheduleRecommendationRefresh("dislike", 700);
      }
    } catch (error) {
      console.error("Dislike action failed:", error);
    }
  }

  async toggleSave(videoId, btn) {
    const isActive = btn.classList.contains("active");
    const newState = !isActive;

    try {
      const response = await fetch(
        this.getApiUrl("backend/api/interactions.php"),
        {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
          },
          body: JSON.stringify({
            video_id: videoId,
            action: "save",
            state: newState,
          }),
        },
      );

      const result = await response.json();

      if (result.success) {
        // Uppdatera knappstatus i UI.
        btn.classList.toggle("active");
        this.triggerActionFeedback(btn);

        // Uppdatera etikett för spara-knappen.
        const labelEl = btn.querySelector(".action-label");
        if (labelEl) {
          labelEl.textContent = newState ? "Sparad ✓" : "Spara";
        }

        this.scheduleRecommendationRefresh("save", 700);
      }
    } catch (error) {
      console.error("Save action failed:", error);
    }
  }

  shareVideo(videoId) {
    const url = `${window.location.origin}/video.php?id=${videoId}`;

    if (navigator.share) {
      navigator
        .share({
          title: "Kolla på den här videon på Daawasho!",
          url: url,
        })
        .catch((err) => console.log("Share failed:", err));
    } else {
      // Kopiera lank till urklipp som fallback.
      navigator.clipboard
        .writeText(url)
        .then(() => {
          alert("Länk kopierad!");
        })
        .catch((err) => {
          console.error("Copy failed:", err);
        });
    }
  }

  showLoginModal() {
    const modal = document.getElementById("login-modal");
    if (modal) {
      modal.style.display = "flex";
    }
  }

  scrollToNextVideo() {
    if (this.currentVideoIndex < this.videoElements.length - 1) {
      this.showVideo(this.currentVideoIndex + 1);
    }
  }

  scrollToPreviousVideo() {
    if (this.currentVideoIndex > 0) {
      this.showVideo(this.currentVideoIndex - 1);
    }
  }
}

// Starta feed-klassen när DOM är redo.
document.addEventListener("DOMContentLoaded", () => {
  new VideoFeed();
});
