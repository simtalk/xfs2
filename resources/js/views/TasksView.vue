<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'

const router = useRouter()
const tasks = ref([])
const loading = ref(false)
const searchForm = ref({
  status: '',
  crawl_type: ''
})

const statusOptions = [
  { label: '全部', value: '' },
  { label: '待执行', value: 'pending' },
  { label: '执行中', value: 'running' },
  { label: '已完成', value: 'completed' },
  { label: '失败', value: 'failed' }
]

const typeOptions = [
  { label: '全部', value: '' },
  { label: '关键词搜索', value: 'search' },
  { label: '笔记详情', value: 'detail' },
  { label: '创作者主页', value: 'creator' }
]

const fetchTasks = async () => {
  loading.value = true
  try {
    const params = new URLSearchParams()
    if (searchForm.value.status) params.append('status', searchForm.value.status)
    if (searchForm.value.crawl_type) params.append('crawl_type', searchForm.value.crawl_type)
    
    const res = await fetch(`/api/tasks?${params.toString()}`)
    const data = await res.json()
    if (data.success) {
      tasks.value = data.data.data
    }
  } catch (e) {
    ElMessage.error('获取任务列表失败')
  } finally {
    loading.value = false
  }
}

const runTask = async (id: number) => {
  try {
    const res = await fetch(`/api/tasks/${id}/run`, { method: 'POST' })
    const data = await res.json()
    if (data.success) {
      ElMessage.success(data.message)
      fetchTasks()
    } else {
      ElMessage.error(data.message || '启动失败')
    }
  } catch (e) {
    ElMessage.error('启动任务失败')
  }
}

const cancelTask = async (id: number) => {
  try {
    const res = await fetch(`/api/tasks/${id}/cancel`, { method: 'PUT' })
    const data = await res.json()
    if (data.success) {
      ElMessage.success('任务已取消')
      fetchTasks()
    }
  } catch (e) {
    ElMessage.error('取消失败')
  }
}

const deleteTask = async (id: number) => {
  try {
    const res = await fetch(`/api/tasks/${id}`, { method: 'DELETE' })
    const data = await res.json()
    if (data.success) {
      ElMessage.success('删除成功')
      fetchTasks()
    }
  } catch (e) {
    ElMessage.error('删除失败')
  }
}

const getStatusType = (status: string) => {
  return {
    'pending': 'warning',
    'running': 'primary',
    'completed': 'success',
    'failed': 'danger',
    'cancelled': 'info'
  }[status] || 'info'
}

const getStatusLabel = (status: string) => {
  return {
    'pending': '待执行',
    'running': '执行中',
    'completed': '已完成',
    'failed': '失败',
    'cancelled': '已取消'
  }[status] || status
}

const getTypeLabel = (type: string) => {
  return {
    'search': '关键词搜索',
    'detail': '笔记详情',
    'creator': '创作者主页'
  }[type] || type
}

onMounted(fetchTasks)
</script>

<template>
  <div class="p-6">
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-2xl font-bold">任务管理</h1>
      <el-button type="primary" @click="router.push('/tasks/new')">新建任务</el-button>
    </div>

    <div class="bg-white rounded-lg shadow p-4 mb-4">
      <el-form :inline="true" :model="searchForm">
        <el-form-item label="状态">
          <el-select v-model="searchForm.status" @change="fetchTasks">
            <el-option v-for="opt in statusOptions" :key="opt.value" :label="opt.label" :value="opt.value" />
          </el-select>
        </el-form-item>
        <el-form-item label="类型">
          <el-select v-model="searchForm.crawl_type" @change="fetchTasks">
            <el-option v-for="opt in typeOptions" :key="opt.value" :label="opt.label" :value="opt.value" />
          </el-select>
        </el-form-item>
        <el-form-item>
          <el-button @click="fetchTasks">刷新</el-button>
        </el-form-item>
      </el-form>
    </div>

    <div v-loading="loading" class="bg-white rounded-lg shadow">
      <el-table :data="tasks" style="width: 100%">
        <el-table-column prop="task_name" label="任务名称" min-width="150" />
        <el-table-column prop="crawl_type" label="类型" width="120">
          <template #default="{ row }">
            {{ getTypeLabel(row.crawl_type) }}
          </template>
        </el-table-column>
        <el-table-column prop="status" label="状态" width="100">
          <template #default="{ row }">
            <el-tag :type="getStatusType(row.status)">
              {{ getStatusLabel(row.status) }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="progress" label="进度" width="100">
          <template #default="{ row }">
            {{ row.progress }}%
          </template>
        </el-table-column>
        <el-table-column prop="stats" label="统计" width="150">
          <template #default="{ row }">
            <span v-if="row.stats">
              作品: {{ row.stats.new_awemes || 0 }}
            </span>
          </template>
        </el-table-column>
        <el-table-column prop="created_at" label="创建时间" width="160" />
        <el-table-column label="操作" width="250">
          <template #default="{ row }">
            <el-button v-if="row.status === 'pending' || row.status === 'failed'" type="primary" size="small" @click="runTask(row.id)">执行</el-button>
            <el-button v-if="row.status === 'running'" type="warning" size="small" @click="cancelTask(row.id)">取消</el-button>
            <el-button type="danger" size="small" @click="deleteTask(row.id)">删除</el-button>
          </template>
        </el-table-column>
      </el-table>
      
      <div v-if="tasks.length === 0 && !loading" class="text-center text-gray-400 py-8">
        暂无任务
      </div>
    </div>
  </div>
</template>