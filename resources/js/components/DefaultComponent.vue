<template>
    <div :dir="direction">
        <div v-if="theme === 'frontend'">
            <router-view></router-view>
        </div>

        <div v-if="theme === 'backend'">
            <main class="db-main" :class="{'expand': isMobile, '!pt-0': isMobile}" v-if="logged">
                <BackendNavbarComponent v-if="!isMobile" />
                <BackendMenuComponent />
                
                <!-- Mobile top header bar -->
                <div v-if="isMobile" 
                    :class="$route.path.includes('kitchen-display-system') ? 'bg-[#211F26] border-[#49454F]' : 'bg-white border-gray-200'"
                    class="fixed top-0 left-0 right-0 h-14 z-50 flex items-center justify-between px-4 border-b select-none">
                    <div class="flex items-center gap-3">
                        <!-- Mobile Hamburger Menu Icon to open sidebar -->
                        <button type="button" @click.prevent="toggleMobileSidebar" class="p-1 -ml-1 text-xl flex items-center justify-center focus:outline-none" :class="$route.path.includes('kitchen-display-system') ? 'text-[#D0BCFF]' : 'text-[#0F172A]'">
                            <i class="fa-solid fa-bars"></i>
                        </button>
                        <span class="font-bold text-base tracking-wide" :class="$route.path.includes('kitchen-display-system') ? 'text-white' : 'text-[#0F172A]'">{{ mobileTitle }}</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <!-- Branch Selector & Profile Dropdowns on Mobile -->
                        <div class="flex items-center gap-4" v-if="logged">
                            <!-- Branch Selector -->
                            <div v-if="authBranch === 0 || (authInfo && authInfo.branch_ids && authInfo.branch_ids.length > 1)" class="relative">
                                <button @click.stop="toggleDropdown('branch')" class="flex items-center text-left gap-1 cursor-pointer">
                                    <i class="lab lab-shop text-[20px] text-[#1772FF]"></i>
                                    <h3 class="capitalize text-[10px] font-medium leading-tight hidden xs:block"
                                        :class="$route.path.includes('kitchen-display-system') ? 'text-white' : 'text-[#0f172a]'">
                                        <span class="block font-normal text-[8px] text-gray-400">{{ $t('label.branch') }}</span>
                                        <b class="font-semibold whitespace-nowrap">{{ branch ? branch.name : '' }}</b>
                                    </h3>
                                    <i class="lab lab-arrow-down text-[10px] ml-0.5"
                                        :class="$route.path.includes('kitchen-display-system') ? 'text-white' : 'text-[#0f172a]'"></i>
                                </button>
                                <ul v-if="filteredBranches && filteredBranches.length > 0"
                                    :class="activeDropdown === 'branch' ? '!scale-y-100 !origin-top active' : ''"
                                    class="p-2 w-fit rounded-lg shadow-xl absolute top-10 right-0 z-50 border border-gray-200 bg-white dropdown-list transition-all duration-300 scale-y-0 origin-top">
                                    <li v-for="branchItem in filteredBranches" :key="branchItem.id"
                                        class="flex items-center gap-2 w-full px-2.5 rounded-md transition hover:bg-gray-100">
                                        <input @click="changeBranch(branchItem.id)" v-model="defaultBranch" type="radio"
                                            :id="'branch_id_mob_' + branchItem.id" :value="branchItem.id" name="branch_mob"
                                            class="w-3 cursor-pointer mb-[1px] accent-primary">
                                        <label :for="'branch_id_mob_' + branchItem.id"
                                            class="capitalize leading-8 text-sm min-w-[150px] cursor-pointer text-heading">
                                            {{ branchItem.name }}
                                        </label>
                                    </li>
                                </ul>
                            </div>

                            <!-- User Profile Dropdown -->
                            <div class="relative">
                                <button @click.stop="toggleDropdown('profile')" class="flex items-center gap-1.5 cursor-pointer">
                                    <img class="flex-shrink-0 w-8 h-8 object-cover rounded-lg" :src="authInfo ? authInfo.image : ''" alt="avatar">
                                    <h3 class="whitespace-nowrap text-[10px] capitalize text-left leading-[14px] hidden sm:block"
                                        :class="$route.path.includes('kitchen-display-system') ? 'text-white' : 'text-[#0f172a]'">
                                        <span class="block text-[8px] text-gray-400">{{ $t('label.hello') }}</span>
                                        <b class="block font-semibold">{{ textShortener(authInfo ? authInfo.name : '', 10) }}</b>
                                    </h3>
                                    <i class="lab lab-arrow-down text-[10px] ml-0.5"
                                        :class="$route.path.includes('kitchen-display-system') ? 'text-white' : 'text-[#0f172a]'"></i>
                                </button>
                                <div
                                    :class="activeDropdown === 'profile' ? '!scale-y-100 !origin-top active' : ''"
                                    class="dropdown-list fixed top-[56px] right-2 z-[60] rounded-xl w-[260px] p-4 shadow-paper bg-white transition-all duration-300 scale-y-0 origin-top">
                                    <div class="w-fit mx-auto text-center mb-3">
                                        <figure class="relative z-10 w-[60px] h-[60px] border-2 border-dashed rounded-full inline-flex items-center justify-center border-white bg-gradient-to-t from-[#FF7A00] to-[#FF016C] before:absolute before:top-1/2 before:left-1/2 before:-translate-x-1/2 before:-translate-y-1/2 before:w-[54px] before:h-[54px] before:rounded-full before:-z-10 before:bg-white">
                                            <img class="w-[50px] h-[50px] rounded-full shadow-avatar" :src="authInfo ? authInfo.image : ''" alt="avatar">
                                        </figure>
                                        <h3 class="font-medium text-xs leading-5 capitalize mt-1 mb-0.5 text-heading">{{ textShortener(authInfo ? authInfo.name : '', 15) }}</h3>
                                        <p class="text-[10px] text-gray-500 mb-0.5">{{ authInfo ? authInfo.email : '' }}</p>
                                    </div>
                                    <nav class="flex flex-col text-left">
                                        <router-link :to="{ name: 'admin.profile.editProfile' }" @click="closeDropdowns"
                                            class="paper-link transition w-full flex items-center gap-2 py-2 border-b last:border-none border-[#EFF0F6] text-xs">
                                            <i class="lab lab-edit text-[14px]"></i>
                                            <span class="capitalize">{{ $t('button.edit_profile') }}</span>
                                        </router-link>

                                        <router-link :to="{ name: 'admin.profile.changePassword' }" @click="closeDropdowns"
                                            class="paper-link transition w-full flex items-center gap-2 py-2 border-b last:border-none border-[#EFF0F6] text-xs">
                                            <i class="lab lab-key text-[14px]"></i>
                                            <span class="capitalize">{{ $t('button.change_password') }}</span>
                                        </router-link>

                                        <button @click="logout()"
                                            class="paper-link transition w-full flex items-center gap-2 py-2 border-b last:border-none border-[#EFF0F6] text-xs text-left">
                                            <i class="lab lab-logout text-[14px]"></i>
                                            <span class="capitalize">{{ $t('button.logout') }}</span>
                                        </button>
                                    </nav>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Main content viewport wrapper -->
                <div :class="{'pt-14 pb-16 px-2': isMobile}">
                    <router-view></router-view>
                </div>

                <!-- Unified Bottom Navigation Bar for Mobile -->
                <div v-if="isMobile" 
                    :class="$route.path.includes('kitchen-display-system') ? 'bg-[#211F26] border-[#49454F] kv-bottom-nav' : 'bg-white border-gray-200'"
                    class="fixed bottom-0 left-0 right-0 h-16 z-50 flex items-center justify-around px-2 select-none border-t shadow-md">
                    <!-- Orders Tab -->
                    <router-link :to="{ name: 'admin.table.order' }" 
                        class="flex flex-col items-center justify-center text-center w-20 cursor-pointer" 
                        :class="getTabClass('table-orders', 'wrapper')">
                        <div class="relative flex items-center justify-center px-5 py-1 rounded-full mb-0.5 transition-all duration-300" 
                            :class="getTabClass('table-orders', 'pill')">
                            <i class="fa-solid fa-receipt text-lg"></i>
                        </div>
                        <span class="text-[10px] font-bold tracking-wider">Orders</span>
                    </router-link>

                    <!-- POS Tab -->
                    <router-link :to="{ name: 'admin.pos' }" 
                        class="flex flex-col items-center justify-center text-center w-20 cursor-pointer" 
                        :class="getTabClass('pos', 'wrapper')">
                        <div class="relative flex items-center justify-center px-5 py-1 rounded-full mb-0.5 transition-all duration-300" 
                            :class="getTabClass('pos', 'pill')">
                            <i class="fa-solid fa-cash-register text-lg"></i>
                        </div>
                        <span class="text-[10px] font-bold tracking-wider">POS</span>
                    </router-link>

                    <!-- Menu Tab -->
                    <router-link :to="{ name: 'admin.items' }" 
                        class="flex flex-col items-center justify-center text-center w-20 cursor-pointer" 
                        :class="getTabClass('items', 'wrapper')">
                        <div class="relative flex items-center justify-center px-5 py-1 rounded-full mb-0.5 transition-all duration-300" 
                            :class="getTabClass('items', 'pill')">
                            <i class="fa-solid fa-utensils text-lg"></i>
                        </div>
                        <span class="text-[10px] font-bold tracking-wider">Menu</span>
                    </router-link>

                    <!-- Settings Tab -->
                    <router-link :to="{ name: 'admin.settings' }" 
                        class="flex flex-col items-center justify-center text-center w-20 cursor-pointer" 
                        :class="getTabClass('settings', 'wrapper')">
                        <div class="relative flex items-center justify-center px-5 py-1 rounded-full mb-0.5 transition-all duration-300" 
                            :class="getTabClass('settings', 'pill')">
                            <i class="fa-solid fa-gear text-lg"></i>
                        </div>
                        <span class="text-[10px] font-bold tracking-wider">Settings</span>
                    </router-link>
                </div>
            </main>

            <div v-if="!logged">
                <router-view></router-view>
            </div>
        </div>

        <div v-if="theme === 'table'">
            <TableNavbarComponent />
            <TableCartComponent />
            <router-view></router-view>
            <TableFooterComponent />
        </div>
    </div>
</template>

<script>
import BackendNavbarComponent from "./layouts/backend/BackendNavbarComponent";
import BackendMenuComponent from "./layouts/backend/BackendMenuComponent";
import TableNavbarComponent from "./layouts/table/TableNavBarComponent.vue";
import TableFooterComponent from "./layouts/table/TableFooterComponent.vue";
import TableCartComponent from "./layouts/table/TableCartComponent.vue";
import displayModeEnum from "../enums/modules/displayModeEnum";
import env from "../config/env";

export default {
    name: "DefaultComponent",
    components: {
        TableCartComponent,
        TableFooterComponent,
        TableNavbarComponent,
        BackendNavbarComponent,
        BackendMenuComponent
    },
    data() {
        return {
            theme: "frontend",
            isMobile: window.innerWidth < 1024,
            defaultBranch: null,
            activeDropdown: null,
        }
    },
    computed: {
        direction: function () {
            return this.$store.getters['frontendLanguage/show'].display_mode === displayModeEnum.RTL ? 'rtl' : 'ltr';
        },
        logged: function () {
            return this.$store.getters.authStatus;
        },
        mobileTitle: function () {
            if (this.$route.path.includes('kitchen-display-system')) {
                return 'Kitchen Terminal';
            } else if (this.$route.path.includes('table-orders')) {
                return 'Table Orders';
            } else if (this.$route.path.includes('pos')) {
                return 'POS Terminal';
            } else if (this.$route.path.includes('items')) {
                return 'Product Catalog';
            } else if (this.$route.path.includes('settings')) {
                return 'Settings';
            }
            return 'QRMenu';
        },
        setting: function () {
            return this.$store.getters['frontendSetting/lists'];
        },
        authInfo: function () {
            return this.$store.getters.authInfo;
        },
        authBranch: function () {
            return this.$store.getters.authBranchId;
        },
        branches: function () {
            return this.$store.getters['backendGlobalState/branches'];
        },
        filteredBranches: function () {
            if (!this.branches) {
                return [];
            }
            if (this.authBranch === 0) {
                return this.branches;
            }
            if (this.authInfo && this.authInfo.branch_ids) {
                return this.branches.filter(b => this.authInfo.branch_ids.includes(b.id));
            }
            return [];
        },
        branch: function () {
            return this.$store.getters['backendGlobalState/branchShow'] || {};
        },
    },
    beforeMount() {
        this.$store.dispatch('frontendSetting/lists').then(res => {
            this.$store.dispatch('frontendLanguage/show', res.data.data.site_default_language).then(res => {

            }).catch();

            this.$store.dispatch("globalState/init", {
                branch_id: res.data.data.site_default_branch,
                language_id: res.data.data.site_default_language
            });
        }).catch();

        if (env.DEMO === "true" || env.DEMO === 'TRUE' || env.DEMO === true || env.DEMO === "1" || env.DEMO === 1) {
            this.$store.dispatch("authcheck").then(res => {
                if (res.data.status === false && (this.theme == "frontend" || this.theme == "backend")) {
                    this.$router.push({ name: "auth.login" });
                };
            }).catch();
        }
    },
    mounted() {
        window.addEventListener('resize', this.handleResize);
        window.addEventListener('click', this.closeDropdowns);
        this.updateThemeClass();
        if (this.logged) {
            this.$store.dispatch("defaultAccess/show").then(res => {
                this.defaultBranch = res.data.data.branch_id;
                this.$store.dispatch('backendGlobalState/branchShow', res.data.data.branch_id).then().catch();
            }).catch();
            this.$store.dispatch('backendGlobalState/branches', {
                paginate: 0,
                order_column: "id",
                order_type: "asc"
            }).then().catch();
        }
    },
    beforeUnmount() {
        window.removeEventListener('resize', this.handleResize);
        window.removeEventListener('click', this.closeDropdowns);
        document.documentElement.classList.remove('kitchen-velocity-theme');
    },
    methods: {
        handleResize() {
            this.isMobile = window.innerWidth < 1024;
            this.updateThemeClass();
        },
        updateThemeClass() {
            if (this.isMobile && this.theme === 'backend' && this.logged && this.$route.path.includes('kitchen-display-system')) {
                document.documentElement.classList.add('kitchen-velocity-theme');
            } else {
                document.documentElement.classList.remove('kitchen-velocity-theme');
            }
        },
        isTabActive(tabName) {
            return this.$route.path.includes(tabName);
        },
        toggleMobileSidebar() {
            if (document?.querySelector(".db-sidebar")?.classList?.contains("active")) {
                document?.querySelector(".db-main")?.classList?.remove("expand");
                document?.querySelector(".db-sidebar")?.classList?.remove("active");
            } else {
                document?.querySelector(".db-sidebar")?.classList?.add("active");
                document?.querySelector(".db-main")?.classList?.add("expand");
            }
        },
        getTabClass(tabName, section) {
            const isActive = this.isTabActive(tabName);
            const isKds = this.$route.path.includes('kitchen-display-system');
            
            if (section === 'wrapper') {
                if (isActive) {
                    return isKds ? 'text-[#E8DEF8]' : 'text-blue-600';
                } else {
                    return isKds ? 'text-[#E6E1E5]/70' : 'text-gray-400';
                }
            } else if (section === 'pill') {
                if (isActive) {
                    return isKds ? 'bg-[#E8DEF8] text-[#1D192B]' : 'bg-[#EEF4FF] text-blue-600';
                } else {
                    return isKds ? 'text-[#E6E1E5]/70 hover:bg-[#E6E1E5]/10' : 'text-gray-400 hover:bg-gray-100';
                }
            }
            return '';
        },
        textShortener: function (text, number = 30) {
            if (!text) return '';
            return text.length > number ? text.substring(0, number) + '..' : text;
        },
        logout: function () {
            this.$store.dispatch("logout").then(res => {
                this.$router.push({ name: "auth.login" });
            }).catch();
        },
        changeBranch: function (id) {
            this.$store.dispatch("defaultAccess/saveOrUpdate", { branch_id: id }).then(res => {
                this.$store.dispatch('backendGlobalState/branchShow', id).then(res => {
                    location.reload();
                }).catch();
            });
        },
        toggleDropdown(name) {
            if (this.activeDropdown === name) {
                this.activeDropdown = null;
            } else {
                this.activeDropdown = name;
            }
        },
        closeDropdowns() {
            this.activeDropdown = null;
        },
    },
    watch: {
        $route(e) {
            if (e.meta.isFrontend === true) {
                this.theme = "frontend";
            } else if (e.meta.isTable === true) {
                this.theme = "table";
            } else {
                this.theme = "backend";
            }
            this.updateThemeClass();
        },
        logged() {
            this.updateThemeClass();
        }
    }
}
</script>