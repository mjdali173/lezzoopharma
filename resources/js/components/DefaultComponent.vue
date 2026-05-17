<template>
  <div v-if="theme === 'loading'">
    <LoadingComponent :props="{ isActive: true }" />
  </div>

  <div v-if="theme === 'frontend'">
    <FrontendNavbarComponent />
    <FrontendCartComponent />
    <router-view></router-view>

    <!-- Lazy load mobile components -->
    <FrontendMobileSideBarComponent v-if="isMobile" />
    <FrontendMobileNavBarComponent v-if="isMobile" />
    <FrontendMobileCategoryComponent v-if="isMobile" />
    <FrontendMobileAccountComponent v-if="isMobile" />

    <FrontendCookiesComponent />
    <FrontendFooterComponent />
    
    <!-- WhatsApp Floating Button -->
    <a href="http://wa.me/9647831110444" target="_blank" class="whatsapp-float" aria-label="WhatsApp">
      <svg viewBox="0 0 32 32" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
        <path d="M16 0C7.164 0 0 7.163 0 16c0 2.842.739 5.508 2.038 7.826L.068 31.012l7.395-1.939C9.745 30.371 12.755 31 16 31c8.837 0 16-7.163 16-16S24.837 0 16 0zm8.338 22.655c-.344.965-2.022 1.773-2.788 1.874-.767.101-1.449.346-4.892-.987-4.383-1.697-7.217-6.05-7.437-6.33-.22-.28-1.788-2.326-1.788-4.436 0-2.11 1.13-3.144 1.534-3.572.403-.428.882-.536 1.178-.536.295 0 .59.003.85.016.271.013.635-.102.994.756.36.857 1.227 2.968 1.335 3.182.108.214.18.464.036.744-.144.28-.216.455-.431.699-.216.243-.453.543-.648.729-.216.206-.44.429-.189.841.251.412 1.118 1.837 2.4 2.977 1.65 1.467 3.042 1.922 3.475 2.139.432.217.684.181.936-.108.251-.289 1.078-1.248 1.366-1.676.288-.428.576-.357.972-.214.396.144 2.511 1.183 2.943 1.399.432.216.72.323.824.502.104.179.104 1.03-.24 1.995z"/>
      </svg>
    </a>
  </div>

  <div v-if="theme === 'backend'">
    <main class="db-main" v-if="logged">
      <BackendNavbarComponent />
      <BackendMenuComponent />
      <router-view></router-view>
    </main>
    <div v-if="!logged">
      <router-view></router-view>
    </div>
  </div>
</template>

<script>
import BackendNavbarComponent from "./layouts/backend/BackendNavbarComponent";
import BackendMenuComponent from "./layouts/backend/BackendMenuComponent";
import FrontendNavbarComponent from "./layouts/frontend/FrontendNavBarComponent";
import FrontendFooterComponent from "./layouts/frontend/FrontendFooterComponent";
import FrontendCartComponent from "./layouts/frontend/FrontendCartComponent";
import FrontendMobileNavBarComponent from "./layouts/frontend/FrontendMobileNavBarComponent";
import FrontendMobileCategoryComponent from "./layouts/frontend/FrontendMobileCategoryComponent";
import FrontendMobileAccountComponent from "./layouts/frontend/FrontendMobileAccountComponent";
import FrontendMobileSideBarComponent from "./layouts/frontend/FrontendMobileSideBarComponent";
import FrontendCookiesComponent from "./layouts/frontend/FrontendCookiesComponent";
import DisplayModeEnum from "../enums/modules/displayModeEnum";
import env from "../config/env";
import LoadingComponent from "../components/frontend/components/LoadingComponent.vue";

export default {
  name: "DefaultComponent",
  components: {
    FrontendMobileSideBarComponent,
    FrontendMobileAccountComponent,
    FrontendMobileCategoryComponent,
    FrontendMobileNavBarComponent,
    FrontendCartComponent,
    FrontendNavbarComponent,
    FrontendFooterComponent,
    BackendNavbarComponent,
    BackendMenuComponent,
    FrontendCookiesComponent,
    LoadingComponent
  },
  data() {
    return {
      theme: "loading",
      isMobile: false, // للتحكم في عرض المكونات الثقيلة على الموبايل
    };
  },
  beforeMount() {
    console.log("beforeMount start");

    // تحديد وضع الـ display mode
    this.displayModeDefine();

    // تفعيل isMobile لتخفيف DOM على الموبايل
    this.isMobile = window.innerWidth <= 768;
    console.log("isMobile:", this.isMobile);

    // جلب إعدادات الـ frontend
    this.$store.dispatch('frontendSetting/lists')
      .then(res => {
        console.log('frontendSetting/lists loaded', res.data);

        return this.$store.dispatch("globalState/init", {
          language_id: res.data.data.site_default_language,
          search_restaurant: "",
          location: null,
          latitude: null,
          longitude: null
        });
      })
      .then(() => console.log('globalState/init done'))
      .catch(err => console.log('Error in beforeMount:', err));

    // DEMO check
    if (env.DEMO === "true" || env.DEMO === true || env.DEMO === "1" || env.DEMO === 1) {
      console.log('Checking DEMO auth');
      this.$store.dispatch("authcheck")
        .then(res => {
          console.log('authcheck result', res.data);
          if (res.data.status === false) {
            this.$router.push({ name: "frontend.home" });
          }
        })
        .catch(err => console.log('Error in authcheck:', err));
    }

    // حماية Push Notifications
    if ('serviceWorker' in navigator) {
      navigator.serviceWorker.ready
        .then(registration => {
          console.log('Service Worker ready', registration);
          // هنا ضع الاشتراك بالـ Push إذا أردت، مع try/catch
        })
        .catch(err => console.warn('Service Worker not ready:', err));
    }

    console.log("beforeMount end");
  },
  computed: {
    logged() {
      return this.$store.getters.authStatus;
    },
    displayMode() {
      return this.$store.getters['globalState/lists'].display_mode;
    },
  },
  methods: {
    displayModeDefine() {
      console.log('displayModeDefine start');
      let dir = this.displayMode === DisplayModeEnum.LTR ? "ltr" : "rtl";
      document.documentElement.setAttribute("dir", dir);
      console.log('displayModeDefine end', dir);
    }
  },
  watch: {
    $route(e) {
      console.log('$route watcher fired', e.fullPath);
      if (e.meta.isFrontend === true) {
        this.theme = "frontend";
      } else {
        this.theme = "backend";
      }
    },
    displayMode() {
      console.log('displayMode watcher fired');
      this.displayModeDefine();
    }
  },
}
</script>
<style scoped>
.whatsapp-float {
  position: fixed;
  width: 60px;
  height: 60px;
  bottom: 30px;
  right: 30px;
  background-color: #25D366;
  color: #FFF;
  border-radius: 50px;
  text-align: center;
  font-size: 30px;
  box-shadow: 2px 2px 10px rgba(0, 0, 0, 0.3);
  z-index: 1000;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.3s ease;
}

.whatsapp-float:hover {
  background-color: #128C7E;
  transform: scale(1.1);
  box-shadow: 2px 2px 15px rgba(0, 0, 0, 0.4);
}

.whatsapp-float svg {
  width: 35px;
  height: 35px;
}

/* استجابة للشاشات الصغيرة */
@media screen and (max-width: 768px) {
  .whatsapp-float {
    width: 50px;
    height: 50px;
    bottom: 80px;
    right: 20px;
    z-index: 10;
  }
  
  .whatsapp-float svg {
    width: 28px;
    height: 28px;
  }
}
</style>