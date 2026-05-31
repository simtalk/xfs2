<script setup lang="ts">
import { ref } from 'vue'
import { useRouter, useRoute } from 'vue-router'

const router = useRouter()
const route = useRoute()

const menuItems = [
  { path: '/home', label: '首页', icon: 'home' },
  { path: '/accounts', label: '账号管理', icon: 'user' },
  { path: '/accounts/search', label: '账号搜索', icon: 'search' },
  { path: '/tasks', label: '任务管理', icon: 'task' },
  { path: '/data/awemes', label: '作品管理', icon: 'video' },
  { path: '/data/comments', label: '评论管理', icon: 'comment' },
  { path: '/data/creators', label: '创作者', icon: 'people' },
]

const isCollapsed = ref(false)

const handleMenuSelect = (path: string) => {
  router.push(path)
}

const isActive = (path: string) => route.path === path
</script>

<template>
  <div class="flex h-screen">
    <!-- 侧边栏 -->
    <aside 
      class="bg-gray-900 text-white transition-all duration-300"
      :class="isCollapsed ? 'w-16' : 'w-64'"
    >
      <div class="p-4 border-b border-gray-700">
        <h1 class="text-xl font-bold truncate" v-if="!isCollapsed">XHS Tracer</h1>
        <div v-else class="text-center text-2xl">X</div>
      </div>
      
      <nav class="py-4">
        <div 
          v-for="item in menuItems" 
          :key="item.path"
          @click="handleMenuSelect(item.path)"
          class="px-4 py-3 cursor-pointer transition flex items-center"
          :class="isActive(item.path) ? 'bg-blue-600' : 'hover:bg-gray-800'"
        >
          <span class="text-lg mr-3">{{ item.icon === 'home' ? '🏠' : item.icon === 'user' ? '👤' : item.icon === 'search' ? '🔍' : item.icon === 'task' ? '📋' : item.icon === 'video' ? '🎬' : item.icon === 'comment' ? '💬' : item.icon === 'people' ? '👥' : '📌' }}</span>
          <span v-if="!isCollapsed">{{ item.label }}</span>
        </div>
      </nav>
      
      <div class="absolute bottom-4 px-4">
        <button 
          @click="isCollapsed = !isCollapsed"
          class="text-gray-400 hover:text-white"
        >
          {{ isCollapsed ? '→' : '←' }}
        </button>
      </div>
    </aside>
    
    <!-- 主内容区 -->
    <main class="flex-1 bg-gray-100 overflow-auto">
      <router-view />
    </main>
  </div>
</template>