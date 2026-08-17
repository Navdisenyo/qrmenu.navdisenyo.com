<template>
    <aside class="db-sidebar"
        :class="$route.path.includes('kitchen-display-system') || $route.path.includes('order-status-screen') ? 'hidden' : ''">
        <div class="db-sidebar-header">
            <router-link class="w-24" :to="{ name: 'admin.dashboard' }">
                <img :src="setting.theme_logo" alt="logo">
            </router-link>
            <button @click.prevent="handleSidebar" class="fa-solid fa-xmark xmark-btn close-db-menu"></button>
        </div>
        <!--        {{ menus }}-->
        <nav class="db-sidebar-nav">
            <ul class="db-sidebar-nav-list" v-if="menus.length > 0" v-for="menu in menus" :key="menu">
                <li class="db-sidebar-nav-item" v-if="menu.url === '#'" @click.prevent="sidebarActive($event)">
                    <a href="javascript:void(0);" class="db-sidebar-nav-title">
                        {{ $t('menu.' + menu.language) }}
                    </a>
                </li>

                <li class="db-sidebar-nav-item" v-else @click.prevent="sidebarActive($event)">
                    <router-link :to="'/admin/' + menu.url" class="db-sidebar-nav-menu">
                        <i class="text-sm" :class="menu.url === 'inventory' ? 'lab lab-bag-2' : menu.icon"></i>
                        <span class="text-base flex-auto">{{ $t('menu.' + menu.language) }}</span>
                    </router-link>
                </li>

                <li class="db-sidebar-nav-item" v-if="menu.children" v-for="children in menu.children"
                    @click.prevent="sidebarActive($event)">
                    <router-link :to="'/admin/' + children.url" class="db-sidebar-nav-menu">
                        <i class="text-sm" :class="children.url === 'inventory' ? 'lab lab-bag-2' : children.icon"></i>
                        <span class="text-base flex-auto">{{ $t('menu.' + children.language) }}</span>
                    </router-link>
                </li>
            </ul>
        </nav>
    </aside>
</template>

<script>
export default {
    name: "BackendMenuComponent",
    data: function () {
        return {
            activeParentId: 1,
            activeChildId: 0,
            sidebarOpen: false,
        }
    },
    computed: {
        setting: function () {
            return this.$store.getters['frontendSetting/lists'];
        },
        menus: function () {
            const rawMenus = JSON.parse(JSON.stringify(this.$store.getters.authMenu));
            
            // 1. Extract the "Table Map" menu item if it exists
            let tableMapItem = null;
            for (let i = 0; i < rawMenus.length; i++) {
                const menu = rawMenus[i];
                if (menu.url === 'table-map') {
                    tableMapItem = menu;
                    rawMenus.splice(i, 1);
                    i--;
                } else if (menu.children && menu.children.length > 0) {
                    const idx = menu.children.findIndex(c => c.url === 'table-map');
                    if (idx !== -1) {
                        tableMapItem = menu.children[idx];
                        menu.children.splice(idx, 1);
                    }
                }
            }
            
            // 2. Nest it under the 'Items' menu
            if (tableMapItem) {
                const itemsMenu = rawMenus.find(menu => menu.url === 'items' || menu.language === 'items');
                if (itemsMenu) {
                    if (!itemsMenu.children) {
                        itemsMenu.children = [];
                    }
                    if (!itemsMenu.children.some(c => c.url === 'table-map')) {
                        itemsMenu.children.push(tableMapItem);
                    }
                }
            }
            
            // 3. Remove "Dining Tables" menu item completely
            const filteredMenus = rawMenus.filter(menu => {
                if (menu.url === 'dining-tables' || menu.language === 'dining_tables') {
                    return false;
                }
                if (menu.children && menu.children.length > 0) {
                    menu.children = menu.children.filter(c => c.url !== 'dining-tables' && c.language !== 'dining_tables');
                }
                return true;
            });
            
            // 4. Append "Customer Feedback" menu item to the list
            filteredMenus.push({
                url: 'customer-feedbacks',
                language: 'customer_feedback',
                icon: 'fa-solid fa-comment-dots',
            });
            
            return filteredMenus;
        },
        sidebar() {
            return this.$store.getters['globalState/lists'].topSidebar;
        },
    },
    mounted() {
        if (this.menus.length === 0) {
            this.$store.commit('authLogout');
            window.location.href = '/#/login';
        }
        this.defaultSidebarActive();

    },
    methods: {
        sidebarActive: function (e) {
            const activeMenu = document.querySelector('.db-sidebar-nav-item.active');
            if (activeMenu) {
                activeMenu.classList.remove('active');
            }
            e?.currentTarget?.classList?.add('active');
        },
        defaultSidebarActive: function () {
            if (document?.querySelector(".db-sidebar-nav-menu")?.classList?.contains("active")) {
                document?.querySelector('.db-sidebar-nav-menu')?.parentElement?.classList?.add('active');
            } else {
                document?.querySelector('.router-link-exact-active')?.parentElement?.classList?.add('active');
            }
        },
        handleSidebar: function () {
            this.sidebarOpen = !this.sidebar;
            this.$store.dispatch("globalState/set", { topSidebar: this.sidebarOpen });

            if (document?.querySelector(".db-sidebar")?.classList?.contains("active")) {
                document?.querySelector(".db-main")?.classList?.remove("expand");
                document?.querySelector(".db-sidebar")?.classList?.remove("active");
            } else {
                document?.querySelector(".db-sidebar")?.classList?.add("active");
                document?.querySelector(".db-main")?.classList?.add("expand");
            }
        },
        defaultSidebarActive: function () {
            const activeMenu = document.querySelector(".db-sidebar-nav-menu.active");
            if (activeMenu) {
                activeMenu.closest(".db-sidebar-nav-item")?.classList.add("active");
            }
        },
    },
    watch: {
        $route() {
            this.$nextTick(() => {
                document.querySelectorAll(".db-sidebar-nav-item").forEach(el => el.classList.remove("active"));
                this.defaultSidebarActive();
            });
        }
    },
}
</script>

