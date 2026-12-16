/**
 * aap.js
 *
 * This file is the entry point of the Vite application. It contains the
 * necessary code to initialize the application and mount the root
 * component to the DOM.
 *
 * When the application is built, Vite uses this file as the input and
 * generates a bundle that can be loaded by the browser.
 *
 * @module aap
 */

import "./app.css";
import Alpine from "alpinejs";
import axios from "axios";
import persist from "@alpinejs/persist";
import fireline from "fireline";
import focus from "@alpinejs/focus";

document.addEventListener("alpine:init", () => {
  // Add TipTap Editor as Alpine.js component
  let Swiper, SwiperModules;

  const includeSwiperLibrary = async () => {
    if (!Swiper) {
      // import swiper
      Swiper = (await import("swiper")).Swiper;

      // import swiper modules
      const modules = await import("swiper/modules");
      SwiperModules = [
        modules.Navigation,
        modules.Pagination,
        modules.Autoplay,
        modules.Parallax,
        modules.EffectFade,
        modules.Controller,
      ];

      // import swiper styles
      await import("swiper/css");
      await import("swiper/css/navigation");
      await import("swiper/css/pagination");
      await import("swiper/css/autoplay");
      await import("swiper/css/parallax");
      await import("swiper/css/effect-fade");
    }
  };

  Alpine.data("swiper", (config = {}) => {
    let slider;
    return {
      hasSlides: false,
      isBeginning: false,
      isEnd: false,
      async init() {
        await includeSwiperLibrary();

        this.$nextTick(() => {
          const el = this.$el.querySelector(".swiper");
          if (!el) return;

          slider = new Swiper(el, {
            modules: SwiperModules,
            on: {
              init: this.updateNavigation.bind(this),
            },
            ...config,
          });
          slider.on("slidesUpdated", this.checkSlides.bind(this));
          slider.on("slideChange", this.updateNavigation.bind(this));
        });
      },
      slider() {
        return slider;
      },
      destroy() {
        // Destroy the Swiper instance
        slider?.destroy();

        // Send it to the garbage collector
        slider = undefined;
      },
      checkSlides(__Swiper) {
        // Determine if there are multiple slides
        this.hasSlides = __Swiper.slides.length > __Swiper.params.slidesPerView;

        // Check if the slider is at the beginning or end
        this.updateNavigation(__Swiper);
      },
      updateNavigation(__Swiper) {
        // Check if the slider is at the beginning or end
        this.isBeginning = __Swiper.isBeginning;
        this.isEnd = __Swiper.isEnd;
      },
    };
  });

  Alpine.data("countdownTimer", (targetDateStr) => ({
    targetTimestamp: new Date(targetDateStr).getTime(),
    days: 0,
    hours: 0,
    minutes: 0,
    seconds: 0,
    isExpired: false,
    timer: null,

    init() {
      this.update();
      this.timer = setInterval(() => {
        this.update();
      }, 1000);
    },

    destroy() {
      clearInterval(this.timer);
    },

    update() {
      const now = new Date().getTime();
      const diff = this.targetTimestamp - now;

      if (diff <= 0) {
        this.isExpired = true;
        this.days = 0;
        this.hours = 0;
        this.minutes = 0;
        this.seconds = 0;
        clearInterval(this.timer);
        return;
      }

      this.days = Math.floor(diff / (1000 * 60 * 60 * 24));
      this.hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
      this.minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
      this.seconds = Math.floor((diff % (1000 * 60)) / 1000);
    },
  }));

  Alpine.data("videoInfo", () => ({
    isPlaying: false,
    FrameUrl: "",
    closePlayer: false,
    isLoading: false,
    playMovie(frameUrl) {
      this.isPlaying = true;
      this.isLoading = true;
      this.FrameUrl = frameUrl;
    },
    cancelPlay() {
      this.isPlaying = false;
      this.FrameUrl = "";
      this.closePlayer = false;
      this.isLoading = false;
    },
  }));

  Alpine.data("manageWatchList", (video = null) => ({
    watchlater: Alpine.$persist([]),
    removeFromWatchLater(vId) {
      this.watchlater = this.watchlater.filter((vid) => vid.id !== vId);
    },
    addToWatchLater() {
      if (!video || this.isWatchLater(video.id)) return;
      this.watchlater.unshift(video);
    },
    isWatchLater(vId) {
      return this.watchlater.some((vid) => vid.id === vId);
    },
  }));

  // Active Automatically intercept links.
  Object.assign(window.FireLine.settings, {
    targetEl: "#app > div",
    csrfToken: document.querySelector('meta[name="csrf-token"]')?.content,
    interceptLinks: true,
    progressBar: true,
    progressColor: "var(--color-accent-600)",
  });
});

document.addEventListener("fireError", () => {
  window.FireLine.context.replaceHtml(
    `<div>
        <div class="mx-auto w-8/12 sm:w-6/12 md:w-5/12 lg:w-4/12 xl:w-3/12 text-center my-16">
            <h2 style="color: var(--color-accent-400)" class="text-6xl font-semibold mb-4">Oops!</h2>
            <p style="color: var(--color-primary-300)" class="text-xl mb-4">Something Went Wrong, Please Try Again Later.</p>
            <button x-on:click="$fire.reload()" style="color: var(--color-accent-400)">&larr; Go Back</button>
        </div>
    </div>`,
  );
});

window.Alpine = Alpine;
window.axios = axios;
window.axios.defaults.headers.common["X-Requested-With"] = "XMLHttpRequest";

Alpine.plugin(persist);
Alpine.plugin(focus);
Alpine.plugin(fireline);
Alpine.start();
