<template>
  <div class="idm-app" :class="{ 'panel-open': !panelCollapsed }">

    <!-- Ambient background grid -->
    <div class="bg-grid" aria-hidden="true">
      <div class="grid-line" v-for="n in 8" :key="n"></div>
    </div>

    <!-- Header -->
    <header class="idm-header" :class="{ scrolled: isScrolled }">
      <div class="header-container">
        <div class="logo-area">
          <div class="logo-mark">
            <i class="fa-solid fa-bolt-lightning"></i>
          </div>
          <div class="logo-text">
            <span class="logo-main">SWIFTLOAD</span>
            <span class="logo-sub">Download Manager</span>
          </div>
        </div>

        <nav class="header-nav">
          <div class="nav-stat">
            <span class="nav-stat-value">{{ completedCount }}</span>
            <span class="nav-stat-label">Done</span>
          </div>
          <div class="nav-divider"></div>
          <div class="nav-stat">
            <span class="nav-stat-value accent">{{ activeCount }}</span>
            <span class="nav-stat-label">Active</span>
          </div>
          <div class="nav-divider"></div>
          <div class="connection-indicator" :class="{ active: activeCount > 0 }">
            <span class="ping-ring"></span>
            <span class="ping-dot"></span>
            <span class="connection-label">{{ activeCount > 0 ? 'Live' : 'Idle' }}</span>
          </div>
        </nav>
      </div>

      <div class="header-underline"></div>
    </header>

    <main class="idm-main">
      <div class="idm-container">

        <!-- Hero section -->
        <section class="hero-section">
          <div class="hero-label"><span class="label-tick"></span> Add Download</div>
          <h1 class="hero-title">Paste. Select. <span class="accent-text">Download.</span></h1>
        </section>

        <!-- Add Download Panel -->
        <div class="add-download-panel" :class="{ collapsed: panelCollapsed }">

          <div class="panel-header" @click="togglePanel">
            <div class="panel-title-row">
              <i class="fa-solid fa-circle-plus panel-icon"></i>
              <span class="panel-title">New Download</span>
              <span class="panel-badge" v-if="videoInfo">Ready</span>
            </div>
            <button class="collapse-btn" :class="{ rotated: panelCollapsed }" @click.stop="togglePanel">
              <i class="fa-solid fa-chevron-up"></i>
            </button>
          </div>

          <transition name="panel-slide">
            <div class="panel-body" v-show="!panelCollapsed">

              <div class="url-input-group">
                <div class="url-input-wrapper">
                  <i class="fa-brands fa-youtube input-icon"></i>
                  <input
                    v-model="url"
                    type="text"
                    placeholder="Paste YouTube URL or Shorts link and press Enter..."
                    class="idm-input"
                    @keyup.enter="fetchInfo"
                    @focus="inputFocused = true"
                    @blur="inputFocused = false"
                    :class="{ focused: inputFocused }"
                  />
                  <button class="input-clear-btn" v-if="url" @click="clearUrl">
                    <i class="fa-solid fa-xmark"></i>
                  </button>
                </div>

                <button @click="fetchInfo" class="fetch-btn" :class="{ loading: loading }">
                  <span class="btn-inner">
                    <i class="fa-solid fa-magnifying-glass" v-if="!loading"></i>
                    <i class="fa-solid fa-spinner fa-spin" v-else></i>
                    <span>{{ loading ? 'Fetching...' : 'Fetch Info' }}</span>
                  </span>
                  <span class="btn-shine"></span>
                </button>
              </div>

              <!-- Loader -->
              <transition name="fade">
                <div v-if="loading" class="loader-container">
                  <div class="loader-bar">
                    <div class="loader-progress"></div>
                  </div>
                  <div class="loader-text">Analyzing video stream&hellip;</div>
                </div>
              </transition>

              <!-- Video info card - Shows immediately after fetching -->
              <transition name="slide-up">
                <div v-if="videoInfo && !loading" class="video-info-card">
                  <div class="video-thumbnail-wrap">
                    <img :src="videoInfo.thumbnail" :alt="videoInfo.title" class="video-thumb">
                    <div class="video-duration-badge">
                      <i class="fa-regular fa-clock"></i>
                      {{ formatDuration(videoInfo.duration) }}
                    </div>
                    <div class="thumb-overlay"></div>
                  </div>
                  <div class="video-meta">
                    <div class="video-source-tag"><i class="fa-brands fa-youtube"></i> YouTube</div>
                    <h3 class="video-title">{{ videoInfo.title }}</h3>
                    <p class="video-uploader">
                      <i class="fa-regular fa-user"></i>
                      {{ videoInfo.uploader }}
                    </p>
                    
                    <!-- Custom Save Path Input - User can write their own path -->
                    <div class="save-path-input-container">
                      <i class="fa-regular fa-folder-open"></i>
                      <input 
                        type="text" 
                        v-model="customSavePath" 
                        placeholder="Save path (e.g., Pictures/YouTube or Videos/MyDownloads)"
                        class="save-path-input"
                        @blur="savePathToLocal"
                      />
                      <div class="save-path-hint">Enter your own folder path</div>
                    </div>
                  </div>
                </div>
              </transition>

              <!-- Quality Selection -->
              <transition name="slide-up">
                <div v-if="videoInfo && !loading" class="quality-section">
                  <div class="section-label">
                    <span class="label-tick"></span> Select Quality
                  </div>
                  <div class="quality-tabs">
                    <button
                      :class="['tab-btn', activeTab === 'video' && 'active']"
                      @click="activeTab = 'video'">
                      <i class="fa-solid fa-film"></i> Video
                    </button>
                    <button
                      :class="['tab-btn', activeTab === 'audio' && 'active']"
                      @click="activeTab = 'audio'">
                      <i class="fa-solid fa-music"></i> Audio Only
                    </button>
                    <div class="tab-slider" :style="{ transform: activeTab === 'audio' ? 'translateX(100%)' : 'translateX(0)' }"></div>
                  </div>

                  <div class="quality-grid">
                    <div
                      v-for="(format, idx) in (activeTab === 'video' ? videoInfo.video_formats : videoInfo.audio_formats)"
                      :key="format.format_id"
                      @click="selectedFormat = format.format_id"
                      :class="['quality-card', selectedFormat === format.format_id && 'selected']"
                      :style="{ animationDelay: idx * 0.05 + 's' }">
                      <div class="quality-res">{{ activeTab === 'video' ? format.resolution : 'MP3' }}</div>
                      <div class="quality-ext">{{ activeTab === 'video' ? format.ext.toUpperCase() : format.bitrate }}</div>
                      <!-- Real file size from API -->
                      <div class="quality-size" v-if="format.file_size_real">{{ format.file_size_real }}</div>
                      <div class="selected-check" v-if="selectedFormat === format.format_id">
                        <i class="fa-solid fa-check"></i>
                      </div>
                    </div>
                  </div>

                  <button @click="startDownload" :disabled="downloading" class="download-btn">
                    <span class="btn-inner">
                      <i class="fa-solid fa-arrow-down-to-bracket" v-if="!downloading"></i>
                      <i class="fa-solid fa-spinner fa-spin" v-else></i>
                      <span>{{ downloading ? 'Starting Download...' : 'Download' }}</span>
                    </span>
                    <span class="btn-glow"></span>
                  </button>
                </div>
              </transition>
            </div>
          </transition>
        </div>

        <!-- Downloads Table Panel -->
        <div class="downloads-panel" ref="downloadsPanel">
          <div class="panel-header no-click">
            <div class="panel-title-row">
              <i class="fa-solid fa-bars-progress panel-icon"></i>
              <span class="panel-title">Downloads</span>
              <span class="count-chip">{{ downloads.length }}</span>
            </div>
            <button class="clear-btn" @click="clearCompleted" :disabled="completedCount === 0">
              <i class="fa-solid fa-trash-can"></i>
              Clear Completed
            </button>
          </div>

          <div class="table-container">
            <div class="table-header">
              <div class="col-file">File</div>
              <div class="col-status">Status</div>
              <div class="col-progress">Progress</div>
              <div class="col-size">Size</div>
              <div class="col-speed">Speed</div>
              <div class="col-eta">ETA</div>
              <div class="col-actions">Actions</div>
            </div>

            <transition name="fade">
              <div v-if="downloads.length === 0" class="empty-state">
                <div class="empty-icon-wrap">
                  <i class="fa-solid fa-inbox empty-icon"></i>
                  <div class="empty-pulse"></div>
                </div>
                <p class="empty-title">Queue is empty</p>
                <p class="empty-sub">Add a YouTube URL above to begin</p>
              </div>
            </transition>

            <transition-group name="row-slide" tag="div" class="table-body">
              <div v-for="download in downloads" :key="download.id" class="table-row">

                <div class="col-file">
                  <div class="file-icon-wrap" :class="download.status">
                    <i :class="getFileIcon(download.status)"></i>
                  </div>
                  <div class="file-info">
                    <div class="file-name" :title="download.title">{{ download.title || 'Unknown' }}</div>
                    <div class="file-type-tag">MP4</div>
                    <div class="file-path" v-if="download.save_path">
                      📁 {{ download.save_path }}
                    </div>
                  </div>
                </div>

                <div class="col-status">
                  <span :class="['status-badge', download.status]">
                    <span class="status-dot"></span>
                    {{ getStatusText(download.status) }}
                  </span>
                </div>

                <div class="col-progress">
                  <div class="progress-track">
                    <div class="progress-fill" :style="{ width: (download.progress || 0) + '%' }" :class="{ completed: download.status === 'completed' }">
                      <div class="progress-shimmer"></div>
                    </div>
                  </div>
                  <span class="progress-pct">{{ Math.round(download.progress || 0) }}<small>%</small></span>
                </div>

                <div class="col-size">
                  <div class="size-stack">
                    <span class="size-downloaded">{{ formatBytes(download.downloaded_size || 0) }}</span>
                    <span class="size-total">/ {{ formatBytes(download.total_size || 0) }}</span>
                  </div>
                </div>

                <div class="col-speed">
                  <span class="speed-val" :class="{ 'speed-high': (download.speed || 0) > 1048576 }">
                    {{ download.status === 'completed' ? '—' : formatSpeed(download.speed || 0) }}
                  </span>
                </div>

                <div class="col-eta">
                  <span class="eta-val">{{ download.status === 'completed' ? '—' : formatETA(download.eta || 0) }}</span>
                </div>

                <div class="col-actions">
                  <button v-if="download.status === 'downloading'"
                          @click="pauseDownload(download.download_id)"
                          class="action-btn" data-tooltip="Pause">
                    <i class="fa-solid fa-pause"></i>
                  </button>
                  <button v-if="download.status === 'paused'"
                          @click="resumeDownload(download.download_id)"
                          class="action-btn" data-tooltip="Resume">
                    <i class="fa-solid fa-play"></i>
                  </button>
                  <button v-if="download.status === 'completed'"
                          @click="downloadFile(download)"
                          class="action-btn accent-btn" data-tooltip="Download">
                    <i class="fa-solid fa-download"></i>
                  </button>
                  <button v-if="download.status === 'completed'"
                          @click="openDownloadFolder(download)"
                          class="action-btn" data-tooltip="Open Folder">
                    <i class="fa-solid fa-folder-open"></i>
                  </button>
                  <button @click="deleteDownload(download.download_id)"
                          class="action-btn danger-btn" data-tooltip="Delete">
                    <i class="fa-solid fa-trash"></i>
                  </button>
                </div>
              </div>
            </transition-group>
          </div>
        </div>
      </div>
    </main>

    <!-- Toast container -->
    <teleport to="body">
      <div class="toast-container">
        <transition-group name="toast-slide" tag="div">
          <div v-for="toast in toasts" :key="toast.id" :class="['toast', toast.type]">
            <i :class="toast.icon"></i>
            <span>{{ toast.message }}</span>
          </div>
        </transition-group>
      </div>
    </teleport>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted, computed } from 'vue'
import axios from 'axios'

const API_BASE_URL = 'http://127.0.0.1:8000/api'

const api = axios.create({
  baseURL: API_BASE_URL,
  headers: { 'Content-Type': 'application/json', Accept: 'application/json' }
})

// State
const url = ref('')
const loading = ref(false)
const downloading = ref(false)
const videoInfo = ref(null)
const selectedFormat = ref(null)
const downloads = ref([])
const activeTab = ref('video')
const panelCollapsed = ref(false)
const pollingIntervals = ref({})
const isScrolled = ref(false)
const inputFocused = ref(false)
const toasts = ref([])
const downloadsPanel = ref(null)

// Custom save path - User can write their own path
const customSavePath = ref(localStorage.getItem('customSavePath') || 'Downloads/YouTube')

// Save path to localStorage
const savePathToLocal = () => {
  localStorage.setItem('customSavePath', customSavePath.value)
  showToast(`Save path set to: ${customSavePath.value}`, 'success')
}

// Function to convert YouTube Shorts URL to regular URL
const convertShortsUrl = (inputUrl) => {
  const shortsRegex = /(?:youtube\.com\/shorts\/)([a-zA-Z0-9_-]{11})/
  const match = inputUrl.match(shortsRegex)
  if (match) {
    const videoId = match[1]
    return `https://www.youtube.com/watch?v=${videoId}`
  }
  return inputUrl
}

const clearUrl = () => {
  url.value = ''
  videoInfo.value = null
  selectedFormat.value = null
}

const completedCount = computed(() => downloads.value.filter(d => d.status === 'completed').length)
const activeCount    = computed(() => downloads.value.filter(d => d.status === 'downloading').length)

// Toast system
let toastId = 0
const showToast = (message, type = 'info') => {
  const icons = { success: 'fa-solid fa-circle-check', error: 'fa-solid fa-circle-exclamation', info: 'fa-solid fa-circle-info' }
  const id = ++toastId
  toasts.value.push({ id, message, type, icon: icons[type] })
  setTimeout(() => { toasts.value = toasts.value.filter(t => t.id !== id) }, 3200)
}

// Scroll detection
const handleScroll = () => { isScrolled.value = window.scrollY > 20 }

const fetchInfo = async () => {
  if (!url.value) return
  
  const convertedUrl = convertShortsUrl(url.value)
  if (convertedUrl !== url.value) {
    url.value = convertedUrl
    showToast('YouTube Shorts detected, converting to regular URL...', 'info')
  }
  
  loading.value = true
  videoInfo.value = null
  try {
    const response = await axios.post(`${API_BASE_URL}/youtube/info`, { url: url.value })
    if (response.data.success) {
      const data = response.data.data
      
      // Add real file sizes from API response
      if (data.video_formats) {
        data.video_formats = data.video_formats.map(f => ({
          ...f,
          file_size_real: f.file_size_real || (f.filesize ? formatBytes(f.filesize) : 'Size unknown')
        }))
      }
      if (data.audio_formats) {
        data.audio_formats = data.audio_formats.map(f => ({
          ...f,
          file_size_real: f.file_size_real || (f.filesize ? formatBytes(f.filesize) : 'Size unknown')
        }))
      }
      
      videoInfo.value = data
      if (data.video_formats?.length) selectedFormat.value = data.video_formats[0].format_id
      showToast('Video info loaded', 'success')
    } else {
      showToast('Error: ' + (response.data.error || 'Invalid URL'), 'error')
    }
  } catch (error) {
    console.error('Fetch error:', error)
    showToast('Failed to fetch video info', 'error')
  } finally {
    loading.value = false
  }
}

const startDownload = async () => {
  if (!selectedFormat.value) { showToast('Select a quality first', 'error'); return }
  downloading.value = true
  try {
    // Find selected format to get real file size
    const selectedFormatData = (activeTab === 'video' ? videoInfo.value.video_formats : videoInfo.value.audio_formats)
      .find(f => f.format_id === selectedFormat.value)
    
    const totalSize = selectedFormatData?.filesize || 50000000
    
    const payload = { 
      url: url.value, 
      format_id: selectedFormat.value, 
      title: videoInfo.value.title, 
      total_size: totalSize,
      save_path: customSavePath.value  // Send custom save path to backend
    }
    
    const response = await api.post('/downloads/start', payload)
    if (response.data.success) {
      url.value = ''
      videoInfo.value = null
      selectedFormat.value = null
      await fetchDownloads()
      showToast('Download started', 'success')
    } else {
      showToast('Download failed: ' + (response.data.error || 'Unknown'), 'error')
    }
  } catch (error) {
    showToast('Download failed: ' + (error.response?.data?.error || error.message), 'error')
  } finally {
    downloading.value = false
  }
}

const fetchDownloads = async () => {
  try {
    const response = await api.get('/downloads')
    if (response.data.success) {
      downloads.value = response.data.downloads.map(d => ({ ...d, title: d.title || 'YouTube Video' }))
      downloads.value.forEach(d => {
        if (d.status === 'downloading' && !pollingIntervals.value[d.download_id]) startPolling(d.download_id)
      })
    }
  } catch {}
}

const startPolling = (downloadId) => {
  if (pollingIntervals.value[downloadId]) clearInterval(pollingIntervals.value[downloadId])
  const interval = setInterval(async () => {
    try {
      const response = await api.get(`/downloads/progress/${downloadId}`)
      const index = downloads.value.findIndex(d => d.download_id === downloadId)
      if (index !== -1) {
        downloads.value[index].progress       = response.data.progress || 0
        downloads.value[index].status         = response.data.status
        downloads.value[index].downloaded_size = response.data.downloaded_size || 0
        downloads.value[index].total_size     = response.data.total_size || 0
        downloads.value[index].speed          = response.data.speed || 0
        downloads.value[index].eta            = response.data.eta || 0
        downloads.value[index].save_path      = response.data.save_path || downloads.value[index].save_path
      }
      if (['completed', 'failed', 'cancelled'].includes(response.data.status)) {
        clearInterval(interval)
        delete pollingIntervals.value[downloadId]
        if (response.data.status === 'completed') { showToast('Download complete!', 'success'); fetchDownloads() }
      }
    } catch {}
  }, 1000)
  pollingIntervals.value[downloadId] = interval
}

const pauseDownload = async (downloadId) => {
  try {
    await api.post(`/downloads/pause/${downloadId}`)
    if (pollingIntervals.value[downloadId]) { clearInterval(pollingIntervals.value[downloadId]); delete pollingIntervals.value[downloadId] }
    await fetchDownloads(); showToast('Paused', 'info')
  } catch { showToast('Pause failed', 'error') }
}

const resumeDownload = async (downloadId) => {
  try {
    await api.post(`/downloads/resume/${downloadId}`)
    await fetchDownloads(); startPolling(downloadId); showToast('Resumed', 'info')
  } catch { showToast('Resume failed', 'error') }
}

const deleteDownload = async (downloadId) => {
  if (!confirm('Remove this download?')) return
  try {
    await api.delete(`/downloads/delete/${downloadId}`)
    if (pollingIntervals.value[downloadId]) { clearInterval(pollingIntervals.value[downloadId]); delete pollingIntervals.value[downloadId] }
    await fetchDownloads(); showToast('Removed', 'info')
  } catch { showToast('Delete failed', 'error') }
}

const downloadFile = (download) => {
  window.open(`${API_BASE_URL}/downloads/${download.download_id}/file`, '_blank')
}

const openDownloadFolder = async (download) => {
  try { 
    await api.get(`/downloads/open-folder/${download.download_id}`)
    showToast('Opening folder...', 'info')
  } catch { 
    showToast('Could not open folder', 'error') 
  }
}

const clearCompleted = async () => {
  const completed = downloads.value.filter(d => d.status === 'completed')
  if (!completed.length) { showToast('No completed downloads', 'info'); return }
  if (!confirm(`Remove ${completed.length} completed download(s)?`)) return
  for (const d of completed) await api.delete(`/downloads/delete/${d.download_id}`)
  await fetchDownloads(); showToast('Cleared', 'success')
}

const togglePanel = () => { panelCollapsed.value = !panelCollapsed.value }

const formatBytes = (bytes) => {
  if (!bytes || bytes === 0) return '0 B'
  const k = 1024, sizes = ['B', 'KB', 'MB', 'GB']
  const i = Math.floor(Math.log(bytes) / Math.log(k))
  return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i]
}

const formatSpeed = (speed) => {
  if (!speed) return '0 B/s'
  if (speed < 1024) return speed.toFixed(0) + ' B/s'
  if (speed < 1048576) return (speed / 1024).toFixed(1) + ' KB/s'
  return (speed / 1048576).toFixed(1) + ' MB/s'
}

const formatDuration = (s) => {
  if (!s) return '0:00'
  return `${Math.floor(s / 60)}:${(s % 60).toString().padStart(2, '0')}`
}

const formatETA = (eta) => {
  if (!eta) return '—'
  if (eta < 60) return eta + 's'
  if (eta < 3600) return Math.floor(eta / 60) + 'm ' + (eta % 60) + 's'
  return Math.floor(eta / 3600) + 'h ' + Math.floor((eta % 3600) / 60) + 'm'
}

const getFileIcon = (status) => ({
  downloading: 'fa-solid fa-arrow-down fa-bounce',
  completed:   'fa-solid fa-circle-check',
  paused:      'fa-solid fa-circle-pause',
  failed:      'fa-solid fa-circle-xmark',
  cancelled:   'fa-solid fa-ban',
  pending:     'fa-solid fa-hourglass-half'
})[status] || 'fa-solid fa-file'

const getStatusText = (status) => ({
  pending: 'Pending', downloading: 'Downloading', paused: 'Paused',
  completed: 'Completed', failed: 'Failed', cancelled: 'Cancelled'
})[status] || status

onMounted(() => {
  fetchDownloads()
  setInterval(fetchDownloads, 5000)
  window.addEventListener('scroll', handleScroll)
})

onUnmounted(() => {
  Object.values(pollingIntervals.value).forEach(clearInterval)
  window.removeEventListener('scroll', handleScroll)
})
</script>

<style>
@import url('https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Syne:wght@400;600;700;800&display=swap');
@import url('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css');

/* ─── TOKENS ─────────────────────────────────────────────── */
:root {
  --bg:          #0a0a0b;
  --bg2:         #111113;
  --bg3:         #18181c;
  --surface:     #1c1c21;
  --surface2:    #222228;
  --border:      rgba(255,255,255,0.07);
  --border-hi:   rgba(255,255,255,0.14);
  --accent:      #00e5b0;
  --accent-dim:  rgba(0,229,176,0.12);
  --accent-mid:  rgba(0,229,176,0.3);
  --text:        #f0f0f2;
  --text2:       #8b8b96;
  --text3:       #55555f;
  --danger:      #ff4d4d;
  --warning:     #f5a623;
  --success:     #00e5b0;
  --mono:        'Space Mono', monospace;
  --sans:        'Syne', sans-serif;
  --radius:      12px;
  --radius-sm:   8px;
  --shadow:      0 8px 40px rgba(0,0,0,0.5);
  --shadow-accent: 0 0 24px rgba(0,229,176,0.15);
}

*, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }

html { scroll-behavior: smooth; }

body {
  background: var(--bg);
  color: var(--text);
  font-family: var(--sans);
  font-size: 14px;
  line-height: 1.6;
  -webkit-font-smoothing: antialiased;
  overflow-x: hidden;
}

/* ─── BACKGROUND GRID ────────────────────────────────────── */
.bg-grid {
  position: fixed;
  inset: 0;
  z-index: 0;
  pointer-events: none;
  overflow: hidden;
}
.grid-line {
  position: absolute;
  top: 0; bottom: 0;
  width: 1px;
  background: linear-gradient(180deg, transparent 0%, var(--border) 30%, var(--border) 70%, transparent 100%);
  animation: gridPulse 6s ease-in-out infinite;
}
.grid-line:nth-child(1)  { left: 12.5%;  animation-delay: 0s; }
.grid-line:nth-child(2)  { left: 25%;    animation-delay: 0.4s; }
.grid-line:nth-child(3)  { left: 37.5%;  animation-delay: 0.8s; }
.grid-line:nth-child(4)  { left: 50%;    animation-delay: 1.2s; }
.grid-line:nth-child(5)  { left: 62.5%;  animation-delay: 0.6s; }
.grid-line:nth-child(6)  { left: 75%;    animation-delay: 1.0s; }
.grid-line:nth-child(7)  { left: 87.5%;  animation-delay: 0.2s; }
.grid-line:nth-child(8)  { left: 100%;   animation-delay: 1.4s; }

@keyframes gridPulse {
  0%, 100% { opacity: 0.4; }
  50%       { opacity: 1; }
}

/* ─── HEADER ─────────────────────────────────────────────── */
.idm-header {
  position: sticky;
  top: 0;
  z-index: 200;
  background: rgba(10,10,11,0.85);
  backdrop-filter: blur(20px);
  -webkit-backdrop-filter: blur(20px);
  border-bottom: 1px solid var(--border);
  transition: background 0.3s, border-color 0.3s, box-shadow 0.3s;
}
.idm-header.scrolled {
  background: rgba(10,10,11,0.97);
  border-color: var(--border-hi);
  box-shadow: 0 4px 32px rgba(0,0,0,0.6);
}

.header-container {
  max-width: 1400px;
  margin: 0 auto;
  padding: 0 32px;
  height: 64px;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.logo-area {
  display: flex;
  align-items: center;
  gap: 14px;
}
.logo-mark {
  width: 40px; height: 40px;
  background: var(--accent);
  border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  color: var(--bg);
  font-size: 18px;
  box-shadow: 0 0 20px rgba(0,229,176,0.4);
  animation: logoBreath 3s ease-in-out infinite;
}
@keyframes logoBreath {
  0%,100% { box-shadow: 0 0 20px rgba(0,229,176,0.4); }
  50%      { box-shadow: 0 0 36px rgba(0,229,176,0.7); }
}
.logo-text { display: flex; flex-direction: column; line-height: 1.1; }
.logo-main {
  font-family: var(--sans);
  font-weight: 800;
  font-size: 18px;
  letter-spacing: 0.12em;
  color: var(--text);
}
.logo-sub {
  font-family: var(--mono);
  font-size: 9px;
  color: var(--text3);
  letter-spacing: 0.08em;
}

.header-nav {
  display: flex;
  align-items: center;
  gap: 20px;
}
.nav-stat { text-align: center; }
.nav-stat-value {
  display: block;
  font-family: var(--mono);
  font-size: 16px;
  font-weight: 700;
  color: var(--text);
}
.nav-stat-value.accent { color: var(--accent); }
.nav-stat-label {
  display: block;
  font-size: 10px;
  color: var(--text3);
  letter-spacing: 0.08em;
  text-transform: uppercase;
}
.nav-divider { width: 1px; height: 30px; background: var(--border-hi); }

.connection-indicator {
  display: flex;
  align-items: center;
  gap: 8px;
  position: relative;
  padding: 6px 12px;
  border: 1px solid var(--border-hi);
  border-radius: 20px;
}
.connection-indicator.active { border-color: var(--accent-mid); }
.ping-dot {
  width: 6px; height: 6px;
  border-radius: 50%;
  background: var(--text3);
  transition: background 0.3s;
}
.connection-indicator.active .ping-dot { background: var(--accent); }
.ping-ring {
  position: absolute;
  width: 6px; height: 6px;
  border-radius: 50%;
  border: 1px solid var(--accent);
  left: 12px;
  opacity: 0;
}
.connection-indicator.active .ping-ring {
  animation: pingRing 1.5s ease-out infinite;
}
@keyframes pingRing {
  0%  { transform: scale(1); opacity: 0.8; }
  100%{ transform: scale(3); opacity: 0; }
}
.connection-label {
  font-family: var(--mono);
  font-size: 11px;
  color: var(--text2);
  letter-spacing: 0.05em;
}
.connection-indicator.active .connection-label { color: var(--accent); }

.header-underline {
  height: 1px;
  background: linear-gradient(90deg, transparent, var(--accent), transparent);
  opacity: 0;
  transition: opacity 0.4s;
}
.idm-header.scrolled .header-underline { opacity: 0.4; }

/* ─── MAIN ───────────────────────────────────────────────── */
.idm-main { position: relative; z-index: 1; padding: 40px 32px 80px; }
.idm-container { max-width: 1400px; margin: 0 auto; }

/* ─── HERO ───────────────────────────────────────────────── */
.hero-section { margin-bottom: 40px; animation: heroIn 0.6s cubic-bezier(0.22,1,0.36,1) both; }
@keyframes heroIn {
  from { opacity: 0; transform: translateY(20px); }
  to   { opacity: 1; transform: translateY(0); }
}
.hero-label {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-family: var(--mono);
  font-size: 11px;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: var(--accent);
  margin-bottom: 12px;
}
.label-tick {
  display: inline-block;
  width: 20px; height: 2px;
  background: var(--accent);
}
.hero-title {
  font-family: var(--sans);
  font-size: clamp(28px, 4vw, 48px);
  font-weight: 800;
  line-height: 1.1;
  color: var(--text);
  letter-spacing: -0.02em;
}
.accent-text { color: var(--accent); }

/* ─── PANELS ─────────────────────────────────────────────── */
.add-download-panel,
.downloads-panel {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 16px;
  margin-bottom: 24px;
  overflow: hidden;
  transition: box-shadow 0.3s;
  animation: panelIn 0.5s cubic-bezier(0.22,1,0.36,1) both;
}
.add-download-panel { animation-delay: 0.1s; }
.downloads-panel    { animation-delay: 0.2s; }
@keyframes panelIn {
  from { opacity:0; transform: translateY(16px); }
  to   { opacity:1; transform: translateY(0); }
}
.add-download-panel:hover,
.downloads-panel:hover {
  box-shadow: 0 0 0 1px var(--border-hi);
}

.panel-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 18px 24px;
  border-bottom: 1px solid var(--border);
  cursor: pointer;
  user-select: none;
  transition: background 0.2s;
}
.panel-header:hover:not(.no-click) { background: var(--surface2); }
.panel-header.no-click { cursor: default; }

.panel-title-row {
  display: flex;
  align-items: center;
  gap: 12px;
}
.panel-icon {
  color: var(--accent);
  font-size: 15px;
}
.panel-title {
  font-family: var(--sans);
  font-weight: 700;
  font-size: 15px;
  color: var(--text);
  letter-spacing: 0.02em;
}
.panel-badge {
  font-family: var(--mono);
  font-size: 9px;
  padding: 2px 8px;
  border-radius: 20px;
  background: var(--accent-dim);
  color: var(--accent);
  border: 1px solid var(--accent-mid);
  text-transform: uppercase;
  letter-spacing: 0.1em;
}
.count-chip {
  font-family: var(--mono);
  font-size: 11px;
  padding: 2px 8px;
  border-radius: 20px;
  background: var(--bg3);
  color: var(--text2);
  border: 1px solid var(--border-hi);
}

.collapse-btn {
  width: 32px; height: 32px;
  background: var(--bg3);
  border: 1px solid var(--border-hi);
  border-radius: 8px;
  color: var(--text2);
  cursor: pointer;
  display: flex; align-items: center; justify-content: center;
  font-size: 12px;
  transition: all 0.3s;
}
.collapse-btn:hover { background: var(--surface2); color: var(--text); }
.collapse-btn.rotated { transform: rotate(180deg); }

.clear-btn {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 16px;
  background: transparent;
  border: 1px solid var(--border-hi);
  border-radius: var(--radius-sm);
  color: var(--text2);
  font-family: var(--sans);
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
}
.clear-btn:hover:not(:disabled) { border-color: var(--danger); color: var(--danger); }
.clear-btn:disabled { opacity: 0.3; cursor: not-allowed; }

/* ─── PANEL BODY ─────────────────────────────────────────── */
.panel-body { padding: 28px; }

/* ─── URL INPUT ──────────────────────────────────────────── */
.url-input-group {
  display: flex;
  gap: 12px;
  margin-bottom: 28px;
  flex-wrap: wrap;
}
.url-input-wrapper {
  flex: 1;
  min-width: 260px;
  position: relative;
}
.input-icon {
  position: absolute;
  left: 16px;
  top: 50%;
  transform: translateY(-50%);
  color: var(--text3);
  font-size: 16px;
  transition: color 0.2s;
  pointer-events: none;
}
.idm-input {
  width: 100%;
  padding: 14px 48px 14px 44px;
  background: var(--bg2);
  border: 1px solid var(--border-hi);
  border-radius: var(--radius);
  color: var(--text);
  font-family: var(--mono);
  font-size: 13px;
  transition: border-color 0.3s, box-shadow 0.3s;
  outline: none;
}
.idm-input::placeholder { color: var(--text3); }
.idm-input.focused,
.idm-input:focus {
  border-color: var(--accent);
  box-shadow: 0 0 0 3px var(--accent-dim);
}
.idm-input.focused ~ .input-icon,
.idm-input:focus ~ .input-icon { color: var(--accent); }
.url-input-wrapper:focus-within .input-icon { color: var(--accent); }

.input-clear-btn {
  position: absolute;
  right: 12px;
  top: 50%;
  transform: translateY(-50%);
  width: 24px; height: 24px;
  background: var(--bg3);
  border: 1px solid var(--border-hi);
  border-radius: 6px;
  color: var(--text3);
  cursor: pointer;
  display: flex; align-items: center; justify-content: center;
  font-size: 11px;
  transition: all 0.2s;
}
.input-clear-btn:hover { color: var(--text); border-color: var(--text3); }

.fetch-btn {
  position: relative;
  padding: 14px 24px;
  background: var(--accent);
  border: none;
  border-radius: var(--radius);
  color: var(--bg);
  font-family: var(--sans);
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
  overflow: hidden;
  transition: transform 0.2s, box-shadow 0.2s;
}
.fetch-btn:hover { transform: translateY(-2px); box-shadow: var(--shadow-accent); }
.fetch-btn:active { transform: translateY(0); }
.fetch-btn.loading { pointer-events: none; opacity: 0.8; }
.btn-inner { display: flex; align-items: center; gap: 8px; position: relative; z-index: 1; }
.btn-shine {
  position: absolute;
  top: -50%; left: -60%;
  width: 40%; height: 200%;
  background: rgba(255,255,255,0.2);
  transform: skewX(-20deg);
  transition: left 0.5s;
}
.fetch-btn:hover .btn-shine { left: 130%; }

/* ─── LOADER ─────────────────────────────────────────────── */
.loader-container { padding: 32px 0; text-align: center; }
.loader-bar {
  height: 2px;
  background: var(--bg3);
  border-radius: 2px;
  overflow: hidden;
  margin-bottom: 16px;
}
.loader-progress {
  height: 100%;
  width: 40%;
  background: var(--accent);
  border-radius: 2px;
  animation: loaderSlide 1.2s ease-in-out infinite;
}
@keyframes loaderSlide {
  0%   { transform: translateX(-100%); }
  100% { transform: translateX(350%); }
}
.loader-text {
  font-family: var(--mono);
  font-size: 12px;
  color: var(--text3);
  letter-spacing: 0.06em;
}

/* ─── VIDEO CARD ─────────────────────────────────────────── */
.video-info-card {
  display: flex;
  gap: 20px;
  background: var(--bg2);
  border: 1px solid var(--border-hi);
  border-radius: 14px;
  padding: 16px;
  margin-bottom: 28px;
  align-items: flex-start;
}
.video-thumbnail-wrap {
  position: relative;
  flex-shrink: 0;
}
.video-thumb {
  width: 160px;
  border-radius: 10px;
  display: block;
  filter: brightness(0.9);
  transition: filter 0.2s;
}
.video-info-card:hover .video-thumb { filter: brightness(1); }
.thumb-overlay {
  position: absolute;
  inset: 0;
  border-radius: 10px;
  border: 1px solid var(--border-hi);
}
.video-duration-badge {
  position: absolute;
  bottom: 6px; right: 6px;
  background: rgba(0,0,0,0.85);
  color: var(--text);
  font-family: var(--mono);
  font-size: 10px;
  padding: 3px 8px;
  border-radius: 6px;
  display: flex; align-items: center; gap: 5px;
}
.video-meta { flex: 1; min-width: 0; }
.video-source-tag {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-family: var(--mono);
  font-size: 10px;
  color: var(--danger);
  border: 1px solid rgba(255,77,77,0.25);
  padding: 2px 8px;
  border-radius: 4px;
  margin-bottom: 10px;
  text-transform: uppercase;
  letter-spacing: 0.06em;
}
.video-title {
  font-size: 15px;
  font-weight: 700;
  color: var(--text);
  margin-bottom: 8px;
  line-height: 1.4;
}
.video-uploader {
  display: flex;
  align-items: center;
  gap: 8px;
  font-family: var(--mono);
  font-size: 12px;
  color: var(--text3);
  margin-bottom: 12px;
}

/* Custom Save Path Input Styles */
.save-path-input-container {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-top: 12px;
  padding: 8px 12px;
  background: var(--bg3);
  border-radius: 8px;
  border: 1px solid var(--border-hi);
  transition: all 0.2s;
}
.save-path-input-container:focus-within {
  border-color: var(--accent);
  box-shadow: 0 0 0 2px var(--accent-dim);
}
.save-path-input-container i {
  color: var(--accent);
  font-size: 12px;
}
.save-path-input {
  flex: 1;
  background: transparent;
  border: none;
  color: var(--text2);
  font-family: var(--mono);
  font-size: 11px;
  outline: none;
}
.save-path-input::placeholder {
  color: var(--text3);
  font-size: 10px;
}
.save-path-hint {
  font-size: 8px;
  color: var(--text3);
  margin-top: 4px;
  padding-left: 24px;
}

/* File path in downloads */
.file-path {
  font-family: var(--mono);
  font-size: 9px;
  color: var(--text3);
  margin-top: 4px;
  word-break: break-all;
  max-width: 250px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

/* ─── QUALITY SECTION ────────────────────────────────────── */
.section-label {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-family: var(--mono);
  font-size: 10px;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: var(--text3);
  margin-bottom: 16px;
}

.quality-tabs {
  display: flex;
  position: relative;
  background: var(--bg2);
  border: 1px solid var(--border-hi);
  border-radius: var(--radius);
  padding: 4px;
  margin-bottom: 20px;
  width: fit-content;
}
.tab-slider {
  position: absolute;
  top: 4px; left: 4px;
  width: calc(50% - 4px);
  height: calc(100% - 8px);
  background: var(--surface2);
  border: 1px solid var(--border-hi);
  border-radius: calc(var(--radius) - 2px);
  transition: transform 0.3s cubic-bezier(0.4,0,0.2,1);
}
.tab-btn {
  position: relative;
  z-index: 1;
  padding: 8px 20px;
  background: none;
  border: none;
  border-radius: calc(var(--radius) - 2px);
  color: var(--text3);
  font-family: var(--sans);
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  display: flex; align-items: center; gap: 8px;
  transition: color 0.2s;
  white-space: nowrap;
}
.tab-btn.active { color: var(--text); }
.tab-btn:hover { color: var(--text2); }

.quality-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
  gap: 10px;
  margin-bottom: 24px;
}
.quality-card {
  background: var(--bg2);
  border: 1px solid var(--border-hi);
  border-radius: 10px;
  padding: 14px 12px;
  text-align: center;
  cursor: pointer;
  position: relative;
  transition: all 0.2s cubic-bezier(0.4,0,0.2,1);
  animation: cardIn 0.4s cubic-bezier(0.22,1,0.36,1) both;
}
.quality-card:hover {
  border-color: var(--accent-mid);
  transform: translateY(-2px);
  box-shadow: 0 8px 24px rgba(0,0,0,0.3);
}
.quality-card.selected {
  border-color: var(--accent);
  background: var(--accent-dim);
  box-shadow: 0 0 0 1px var(--accent-mid);
}
@keyframes cardIn {
  from { opacity:0; transform:scale(0.9) translateY(8px); }
  to   { opacity:1; transform:scale(1) translateY(0); }
}
.quality-res {
  font-family: var(--sans);
  font-size: 15px;
  font-weight: 800;
  color: var(--text);
  margin-bottom: 4px;
}
.quality-ext {
  font-family: var(--mono);
  font-size: 10px;
  color: var(--text3);
  text-transform: uppercase;
  letter-spacing: 0.08em;
}
.quality-size {
  font-family: var(--mono);
  font-size: 10px;
  color: var(--accent);
  margin-top: 6px;
}
.selected-check {
  position: absolute;
  top: -6px; right: -6px;
  width: 18px; height: 18px;
  background: var(--accent);
  color: var(--bg);
  border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  font-size: 10px;
  animation: checkPop 0.3s cubic-bezier(0.34,1.56,0.64,1);
}
@keyframes checkPop {
  from { transform: scale(0); }
  to   { transform: scale(1); }
}

.download-btn {
  position: relative;
  width: 100%;
  padding: 16px;
  background: var(--accent);
  border: none;
  border-radius: var(--radius);
  color: var(--bg);
  font-family: var(--sans);
  font-size: 15px;
  font-weight: 800;
  cursor: pointer;
  overflow: hidden;
  letter-spacing: 0.02em;
  transition: transform 0.2s, box-shadow 0.2s;
}
.download-btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 8px 32px rgba(0,229,176,0.35);
}
.download-btn:disabled { opacity: 0.5; cursor: not-allowed; }
.btn-glow {
  position: absolute;
  inset: 0;
  background: rgba(255,255,255,0.08);
  opacity: 0;
  transition: opacity 0.3s;
}
.download-btn:hover .btn-glow { opacity: 1; }

/* ─── TABLE ──────────────────────────────────────────────── */
.table-container { overflow-x: auto; }

.table-header {
  display: grid;
  grid-template-columns: 2.5fr 1fr 1.4fr 1fr 0.9fr 0.8fr 1.1fr;
  padding: 12px 24px;
  background: var(--bg2);
  border-bottom: 1px solid var(--border);
  font-family: var(--mono);
  font-size: 10px;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  color: var(--text3);
}

.table-body { }

.table-row {
  display: grid;
  grid-template-columns: 2.5fr 1fr 1.4fr 1fr 0.9fr 0.8fr 1.1fr;
  padding: 16px 24px;
  border-bottom: 1px solid var(--border);
  align-items: center;
  transition: background 0.2s;
  animation: rowIn 0.4s cubic-bezier(0.22,1,0.36,1) both;
}
@keyframes rowIn {
  from { opacity:0; transform: translateX(-12px); }
  to   { opacity:1; transform: translateX(0); }
}
.table-row:hover { background: var(--surface2); }
.table-row:last-child { border-bottom: none; }

/* ─── EMPTY STATE ────────────────────────────────────────── */
.empty-state {
  padding: 80px 40px;
  text-align: center;
}
.empty-icon-wrap {
  position: relative;
  width: 64px; height: 64px;
  margin: 0 auto 20px;
}
.empty-icon {
  font-size: 36px;
  color: var(--text3);
  position: relative;
  z-index: 1;
  line-height: 64px;
}
.empty-pulse {
  position: absolute;
  inset: -8px;
  border-radius: 50%;
  border: 1px solid var(--border-hi);
  animation: emptyPulse 2.5s ease-in-out infinite;
}
@keyframes emptyPulse {
  0%,100% { transform:scale(1); opacity:0.5; }
  50%      { transform:scale(1.2); opacity:0; }
}
.empty-title {
  font-weight: 700;
  font-size: 16px;
  color: var(--text2);
  margin-bottom: 6px;
}
.empty-sub {
  font-family: var(--mono);
  font-size: 12px;
  color: var(--text3);
}

/* ─── TABLE CELLS ────────────────────────────────────────── */
.col-file {
  display: flex;
  align-items: center;
  gap: 14px;
  min-width: 0;
}
.file-icon-wrap {
  width: 36px; height: 36px;
  border-radius: 8px;
  display: flex; align-items: center; justify-content: center;
  font-size: 15px;
  flex-shrink: 0;
  border: 1px solid var(--border-hi);
  background: var(--bg2);
  color: var(--text3);
  transition: all 0.3s;
}
.file-icon-wrap.downloading { color: var(--accent); border-color: var(--accent-mid); background: var(--accent-dim); }
.file-icon-wrap.completed   { color: var(--success); border-color: rgba(0,229,176,0.3); background: rgba(0,229,176,0.08); }
.file-icon-wrap.failed      { color: var(--danger); border-color: rgba(255,77,77,0.3); background: rgba(255,77,77,0.08); }
.file-icon-wrap.paused      { color: var(--warning); border-color: rgba(245,166,35,0.3); background: rgba(245,166,35,0.08); }

.file-info { min-width: 0; }
.file-name {
  font-weight: 600;
  font-size: 13px;
  color: var(--text);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 280px;
}
.file-type-tag {
  font-family: var(--mono);
  font-size: 9px;
  color: var(--text3);
  letter-spacing: 0.08em;
  margin-top: 2px;
}

/* STATUS */
.status-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 5px 10px;
  border-radius: 6px;
  font-family: var(--mono);
  font-size: 10px;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  border: 1px solid transparent;
  white-space: nowrap;
}
.status-dot {
  width: 5px; height: 5px;
  border-radius: 50%;
  flex-shrink: 0;
}
.status-badge.downloading { background: var(--accent-dim); color: var(--accent); border-color: var(--accent-mid); }
.status-badge.downloading .status-dot { background: var(--accent); animation: blink 1.2s ease-in-out infinite; }
.status-badge.completed   { background: rgba(0,229,176,0.08); color: var(--success); border-color: rgba(0,229,176,0.2); }
.status-badge.completed .status-dot   { background: var(--success); }
.status-badge.paused      { background: rgba(245,166,35,0.08); color: var(--warning); border-color: rgba(245,166,35,0.2); }
.status-badge.paused .status-dot      { background: var(--warning); }
.status-badge.failed      { background: rgba(255,77,77,0.08); color: var(--danger); border-color: rgba(255,77,77,0.2); }
.status-badge.failed .status-dot      { background: var(--danger); }
.status-badge.pending     { background: var(--bg3); color: var(--text3); border-color: var(--border-hi); }
.status-badge.pending .status-dot     { background: var(--text3); }
@keyframes blink {
  0%,100% { opacity:1; }
  50%      { opacity:0.2; }
}

/* PROGRESS */
.col-progress { display: flex; align-items: center; gap: 10px; }
.progress-track {
  flex: 1;
  height: 4px;
  background: var(--bg3);
  border-radius: 4px;
  overflow: hidden;
}
.progress-fill {
  height: 100%;
  background: var(--accent);
  border-radius: 4px;
  transition: width 0.6s cubic-bezier(0.4,0,0.2,1);
  position: relative;
  overflow: hidden;
}
.progress-fill.completed { background: var(--success); }
.progress-shimmer {
  position: absolute;
  inset: 0;
  background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
  animation: shimmer 1.5s ease-in-out infinite;
}
@keyframes shimmer {
  0%   { transform: translateX(-100%); }
  100% { transform: translateX(100%); }
}
.progress-fill.completed .progress-shimmer { display: none; }
.progress-pct {
  font-family: var(--mono);
  font-size: 12px;
  font-weight: 700;
  color: var(--text);
  min-width: 36px;
  text-align: right;
}
.progress-pct small { font-size: 9px; color: var(--text3); }

/* SIZE, SPEED, ETA */
.size-stack { display: flex; flex-direction: column; gap: 1px; }
.size-downloaded { font-family: var(--mono); font-size: 12px; font-weight: 700; color: var(--text); }
.size-total      { font-family: var(--mono); font-size: 10px; color: var(--text3); }
.speed-val {
  font-family: var(--mono);
  font-size: 12px;
  color: var(--text2);
  transition: color 0.3s;
}
.speed-val.speed-high { color: var(--accent); font-weight: 700; }
.eta-val { font-family: var(--mono); font-size: 12px; color: var(--text3); }

/* ─── ACTIONS ────────────────────────────────────────────── */
.col-actions { display: flex; gap: 6px; align-items: center; }
.action-btn {
  width: 32px; height: 32px;
  border: 1px solid var(--border-hi);
  border-radius: 8px;
  background: var(--bg2);
  color: var(--text3);
  cursor: pointer;
  display: flex; align-items: center; justify-content: center;
  font-size: 12px;
  transition: all 0.2s;
  position: relative;
}
.action-btn::after {
  content: attr(data-tooltip);
  position: absolute;
  bottom: calc(100% + 6px);
  left: 50%; transform: translateX(-50%);
  background: var(--surface2);
  border: 1px solid var(--border-hi);
  color: var(--text);
  font-family: var(--mono);
  font-size: 9px;
  padding: 4px 8px;
  border-radius: 4px;
  white-space: nowrap;
  pointer-events: none;
  opacity: 0;
  transition: opacity 0.2s;
  letter-spacing: 0.05em;
}
.action-btn:hover::after { opacity: 1; }
.action-btn:hover { background: var(--surface2); color: var(--text); border-color: var(--text3); transform: translateY(-1px); }
.action-btn.accent-btn:hover { border-color: var(--accent); color: var(--accent); background: var(--accent-dim); }
.action-btn.danger-btn:hover { border-color: var(--danger); color: var(--danger); background: rgba(255,77,77,0.08); }

/* ─── TRANSITIONS ────────────────────────────────────────── */
.fade-enter-active, .fade-leave-active { transition: opacity 0.3s; }
.fade-enter-from, .fade-leave-to { opacity: 0; }

.slide-up-enter-active { transition: all 0.4s cubic-bezier(0.22,1,0.36,1); }
.slide-up-leave-active { transition: all 0.2s ease; }
.slide-up-enter-from { opacity:0; transform: translateY(20px); }
.slide-up-leave-to   { opacity:0; transform: translateY(-8px); }

.panel-slide-enter-active { transition: all 0.4s cubic-bezier(0.22,1,0.36,1); max-height: 1000px; }
.panel-slide-leave-active { transition: all 0.3s ease; max-height: 1000px; }
.panel-slide-enter-from, .panel-slide-leave-to { opacity:0; max-height: 0; }

.row-slide-enter-active { transition: all 0.4s cubic-bezier(0.22,1,0.36,1); }
.row-slide-leave-active { transition: all 0.2s ease; }
.row-slide-enter-from { opacity:0; transform: translateX(-20px); }
.row-slide-leave-to   { opacity:0; transform: translateX(20px); }

.toast-slide-enter-active { transition: all 0.35s cubic-bezier(0.22,1,0.36,1); }
.toast-slide-leave-active { transition: all 0.2s ease; }
.toast-slide-enter-from { opacity:0; transform: translateX(40px); }
.toast-slide-leave-to   { opacity:0; transform: translateX(40px); }

/* ─── TOASTS ─────────────────────────────────────────────── */
.toast-container {
  position: fixed;
  bottom: 28px; right: 28px;
  z-index: 9999;
  display: flex;
  flex-direction: column;
  gap: 10px;
}
.toast {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 18px;
  border-radius: 10px;
  font-family: var(--mono);
  font-size: 12px;
  border: 1px solid var(--border-hi);
  background: var(--surface2);
  color: var(--text);
  box-shadow: 0 8px 32px rgba(0,0,0,0.5);
  min-width: 220px;
}
.toast.success { border-color: var(--accent-mid); }
.toast.success i { color: var(--accent); }
.toast.error { border-color: rgba(255,77,77,0.3); }
.toast.error i { color: var(--danger); }
.toast.info i { color: var(--text2); }

/* ─── RESPONSIVE ─────────────────────────────────────────── */
@media (max-width: 900px) {
  .idm-main { padding: 24px 16px 60px; }
  .panel-body { padding: 20px; }
  .url-input-group { flex-direction: column; }
  .table-header,
  .table-row { grid-template-columns: 1fr; gap: 8px; }
  .table-header { display: none; }
  .table-row { padding: 16px; display: flex; flex-wrap: wrap; gap: 10px; }
  .col-file   { width: 100%; }
  .col-progress { width: 100%; }
  .col-actions { width: 100%; }
  .video-info-card { flex-direction: column; }
  .video-thumb { width: 100%; }
  .header-container { padding: 0 16px; }
}

@media (max-width: 600px) {
  .logo-sub { display: none; }
  .hero-title { font-size: 24px; }
  .nav-stat:first-child,
  .nav-stat:nth-child(3) { display: none; }
  .nav-divider:first-of-type { display: none; }
}
</style>