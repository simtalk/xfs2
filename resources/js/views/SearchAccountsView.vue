<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { ElMessage } from 'element-plus'

const keyword = ref('')
const results = ref<any[]>([])
const loading = ref(false)

const searchAccounts = async () => {
  if (!keyword.value.trim()) {
    ElMessage.warning('请输入搜索关键词')
    return
  }
  
  loading.value = true
  try {
    const res = await fetch(`/api/search/accounts?keyword=${encodeURIComponent(keyword.value)}`)
    const data = await res.json()
    if (data.success) {
      results.value = data.data.items || []
    } else {
      ElMessage.error(data.message || '搜索失败')
    }
  } catch (e) {
    ElMessage.error('搜索失败')
  } finally {
    loading.value = false
  }
}

const addToMonitor = async (user: any) => {
  try {
    const res = await fetch('/api/monitor', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        user_id: user.user_id,
        nickname: user.nickname,
        avatar: user.avatar,
        notify_enabled: true
      })
    })
    const data = await res.json()
    if (data.success) {
      ElMessage.success('已添加到监控')
    } else {
      ElMessage.error(data.message || '添加失败')
    }
  } catch (e) {
    ElMessage.error('添加失败')
  }
}

const createTaskForCreator = async (user: any) => {
  try {
    const res = await fetch('/api/tasks', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        task_name: `采集 ${user.nickname} 的作品`,
        crawl_type: 'creator',
        parameters: {
          user_id: user.user_id,
          max_pages: 5
        }
      })
    })
    const data = await res.json()
    if (data.success) {
      ElMessage.success('任务创建成功')
    } else {
      ElMessage.error(data.message || '创建失败')
    }
  } catch (e) {
    ElMessage.error('创建失败')
  }
}
</script>

<template>
  <div class="p-6">
    <h1 class="text-2xl font-bold mb-6">账号搜索</h1>
    
    <div class="bg-white rounded-lg shadow p-4 mb-6">
      <el-input 
        v-model="keyword" 
        placeholder="输入关键词搜索小红书账号" 
        size="large"
        @keyup.enter="searchAccounts"
      >
        <template #append>
          <el-button :loading="loading" @click="searchAccounts">搜索</el-button>
        </template>
      </el-input>
    </div>

    <div v-loading="loading" class="space-y-4">
      <div v-if="results.length === 0 && !loading" class="text-center text-gray-400 py-8">
        输入关键词开始搜索
      </div>
      
      <div v-for="user in results" :key="user.user_id" class="bg-white rounded-lg shadow p-4 flex items-center">
        <img :src="user.avatar" class="w-16 h-16 rounded-full object-cover mr-4" />
        <div class="flex-1">
          <div class="flex items-center">
            <span class="font-bold text-lg">{{ user.nickname }}</span>
            <span class="ml-2 text-gray-500">粉丝: {{ user.followers_count }}</span>
          </div>
          <div class="text-gray-600 text-sm mt-1">{{ user.desc || '暂无简介' }}</div>
          <div class="text-xs text-gray-400 mt-1">UID: {{ user.user_id }}</div>
        </div>
        <div class="space-x-2">
          <el-button type="primary" size="small" @click="createTaskForCreator(user)">采集作品</el-button>
          <el-button size="small" @click="addToMonitor(user)">监控</el-button>
        </div>
      </div>
    </div>
  </div>
</template>