<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import { useRouter } from 'vue-router'
import * as echarts from 'echarts'

const router = useRouter()
const stats = ref({
  total_awemes: 0,
  total_comments: 0,
  total_creators: 0,
  total_tasks: 0,
  running_tasks: 0,
  today_awemes: 0
})
const recentTasks = ref([])
const loading = ref(true)

const fetchStats = async () => {
  try {
    const res = await fetch('/api/stats')
    const data = await res.json()
    if (data.success) {
      stats.value = data.data
    }
  } catch (e) {
    console.error(e)
  }
}

const fetchRecentTasks = async () => {
  try {
    const res = await fetch('/api/tasks?per_page=5')
    const data = await res.json()
    if (data.success) {
      recentTasks.value = data.data.data
    }
  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  fetchStats()
  fetchRecentTasks()
})

const navigateTo = (path: string) => {
  router.push(path)
}
</script>

<template>
  <div class="p-6">
    <h1 class="text-2xl font-bold mb-6">数据概览</h1>
    
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
      <div class="bg-white rounded-lg shadow p-4 cursor-pointer hover:shadow-lg transition" @click="navigateTo('/data/awemes')">
        <div class="text-gray-500 text-sm">作品总数</div>
        <div class="text-3xl font-bold text-blue-600">{{ stats.total_awemes }}</div>
        <div class="text-xs text-gray-400 mt-2">今日新增: {{ stats.today_awemes }}</div>
      </div>
      
      <div class="bg-white rounded-lg shadow p-4 cursor-pointer hover:shadow-lg transition" @click="navigateTo('/data/comments')">
        <div class="text-gray-500 text-sm">评论总数</div>
        <div class="text-3xl font-bold text-green-600">{{ stats.total_comments }}</div>
      </div>
      
      <div class="bg-white rounded-lg shadow p-4 cursor-pointer hover:shadow-lg transition" @click="navigateTo('/data/creators')">
        <div class="text-gray-500 text-sm">创作者总数</div>
        <div class="text-3xl font-bold text-purple-600">{{ stats.total_creators }}</div>
      </div>
      
      <div class="bg-white rounded-lg shadow p-4 cursor-pointer hover:shadow-lg transition" @click="navigateTo('/tasks')">
        <div class="text-gray-500 text-sm">任务总数</div>
        <div class="text-3xl font-bold text-orange-600">{{ stats.total_tasks }}</div>
        <div class="text-xs text-gray-400 mt-2">执行中: {{ stats.running_tasks }}</div>
      </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <div class="bg-white rounded-lg shadow p-4">
        <h2 class="text-lg font-semibold mb-4">快捷操作</h2>
        <div class="grid grid-cols-2 gap-4">
          <button @click="navigateTo('/tasks/new')" class="p-4 bg-blue-50 rounded-lg hover:bg-blue-100 transition text-left">
            <div class="text-blue-600 font-medium">新建采集任务</div>
            <div class="text-gray-500 text-sm">创建关键词搜索、笔记详情或创作者主页采集任务</div>
          </button>
          <button @click="navigateTo('/accounts/search')" class="p-4 bg-green-50 rounded-lg hover:bg-green-100 transition text-left">
            <div class="text-green-600 font-medium">搜索账号</div>
            <div class="text-gray-500 text-sm">输入关键词查找小红书账号</div>
          </button>
          <button @click="navigateTo('/monitor')" class="p-4 bg-purple-50 rounded-lg hover:bg-purple-100 transition text-left">
            <div class="text-purple-600 font-medium">博主动态监控</div>
            <div class="text-gray-500 text-sm">监控博主新作品发布</div>
          </button>
          <button @click="navigateTo('/keywords')" class="p-4 bg-orange-50 rounded-lg hover:bg-orange-100 transition text-left">
            <div class="text-orange-600 font-medium">关键词监控</div>
            <div class="text-gray-500 text-sm">设置关键词匹配通知</div>
          </button>
        </div>
      </div>

      <div class="bg-white rounded-lg shadow p-4">
        <h2 class="text-lg font-semibold mb-4">最近任务</h2>
        <div v-if="loading" class="text-center text-gray-400 py-4">加载中...</div>
        <div v-else-if="recentTasks.length === 0" class="text-center text-gray-400 py-4">暂无任务</div>
        <div v-else class="space-y-3">
          <div v-for="task in recentTasks" :key="task.id" class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
            <div>
              <div class="font-medium">{{ task.task_name }}</div>
              <div class="text-xs text-gray-500">{{ task.crawl_type_label }}</div>
            </div>
            <span :class="{
              'bg-yellow-100 text-yellow-700': task.status === 'pending',
              'bg-blue-100 text-blue-700': task.status === 'running',
              'bg-green-100 text-green-700': task.status === 'completed',
              'bg-red-100 text-red-700': task.status === 'failed'
            }" class="px-2 py-1 rounded text-xs">
              {{ task.status_label }}
            </span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>