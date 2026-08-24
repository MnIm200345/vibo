import { createRouter, createWebHistory } from 'vue-router'
import { useUserStore } from '../stores/userStore.js'

import IntroPage from '../pages/IntroPage.vue'
import AuthPage from '../pages/AuthPage.vue'
import DiscoverPage from '../pages/DiscoverPage.vue'
import MatchingPage from '../pages/MatchingPage.vue'
import EventsPage from '../pages/EventsPage.vue'
import MapPage from '../pages/MapPage.vue'
import ChatPage from '../pages/ChatPage.vue'
import ProfilePage from '../pages/ProfilePage.vue'

const routes = [
  { path: '/', name: 'intro', component: IntroPage },
  { path: '/welcome', name: 'auth', component: AuthPage },
  { path: '/entdecken', name: 'entdecken', component: DiscoverPage },
  { path: '/matching', name: 'matching', component: MatchingPage },
  { path: '/events', name: 'events', component: EventsPage },
  { path: '/karte', name: 'karte', component: MapPage },
  { path: '/chat', name: 'chat', component: ChatPage },
  { path: '/profil', name: 'profil', component: ProfilePage }
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior() { return { top: 0 } }
})

const PUBLIC = ['intro', 'auth', 'entdecken', 'events', 'karte']
const GUEST_ONLY = ['intro', 'auth']

router.beforeEach((to) => {
  const user = useUserStore()
  // Nicht eingeloggt + geschützte Seite -> Intro
  if (!user.loggedIn && !PUBLIC.includes(to.name)) {
    return { name: 'intro' }
  }
  // Eingeloggt + Intro/Auth -> Discover
  if (user.loggedIn && GUEST_ONLY.includes(to.name)) {
    return { name: 'entdecken' }
  }
})

export default router
