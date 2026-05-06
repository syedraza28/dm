import { createRouter, createWebHistory } from 'vue-router'
import DownloadManager from './Pages/DownloadManager.vue'

console.log('Router file loaded')  // Check if router loads

const routes = [
    { path: '/', name: 'DownloadManager', component: DownloadManager }
]

const router = createRouter({
    history: createWebHistory(),
    routes
})

console.log('Router created', router)  // Check router object

export default router