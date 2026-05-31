<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { ElMessage } from 'element-plus'

const awemes = ref([])
const loading = ref(false)
const filters = ref({
  keyword: '',
  user_id: '',
  start_date: '',
  end_date: ''
})
const selectedIds = ref<number[]>([])

const fetchAwemes = async () => {
  loading.value = true
  try {
    const params = new URLSearchParams()
    if (filters.value.keyword) params.append('keyword', filters.value.keyword)
    if (filters.value.user_id) params.append('user_id', filters.value.user_id)
    if (filters.value.start_date) params.append('start_date', filters.value.start_date)
    if (filters.value.end_date) params.append('end_date', filters.value.end_date)
    
    const res = await fetch(`/api/data/awemes?${params.toString()}`)
    const data = await res.json()
    if (data.success) {
      awemes.value = data.data.data
    }
  } catch (e) {
    ElMessage.error('获取作品列表失败')
  } finally {
    loading.value = false
  }
}

const exportData = async () => {
  if (selectedIds.value.length === 0) {
    ElMessage.warning('请先选择要导出的数据')
    return
  }
  
  try {
    const params = new URLSearchParams()
    params.append('type', 'awemes')
    selectedIds.value.forEach(id => params.append('ids[]', String(id)))
    
    window.open(`/api/data/export?${params.toString()}`, '_blank')
  } catch (e) {
    ElMessage.error('导出失败')
  }
}

const handleSelectionChange = (selection: any[]) => {
  selectedIds.value = selection.map(item => item.id)
}

onMounted(fetchAwemes)
</script>

<template>
  <div class="p-6">
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-2xl font-bold">作品管理</h1>
      <el-button @click="exportData" :disabled="selectedIds.length === 0">
        导出选中 ({{ selectedIds.length }})
      </el-button>
    </div>

    <div class="bg-white rounded-lg shadow p-4 mb-4">
      <el-form :inline="true" :model="filters">
        <el-form-item label="关键词">
          <el-input v-model="filters.keyword" placeholder="搜索关键词" clearable />
        </el-form-item>
        <el-form-item label="用户ID">
          <el-input v-model="filters.user_id" placeholder="用户ID" clearable />
        </el-form-item>
        <el-form-item label="开始日期">
          <el-date-picker v-model="filters.start_date" type="date" placeholder="选择日期" />
        </el-form-item>
        <el-form-item label="结束日期">
          <el-date-picker v-model="filters.end_date" type="date" placeholder="选择日期" />
        </el-form-item>
        <el-form-item>
          <el-button type="primary" @click="fetchAwemes">筛选</el-button>
          <el-button @click="filters = { keyword: '', user_id: '', start_date: '', end_date: '' }; fetchAwemes()">重置</el-button>
        </el-form-item>
      </el-form>
    </div>

    <div v-loading="loading" class="bg-white rounded-lg shadow">
      <el-table :data="awemes" @selection-change="handleSelectionChange" style="width: 100%">
        <el-table-column type="selection" width="55" />
        <el-table-column prop="aweme_id" label="笔记ID" width="200" />
        <el-table-column prop="title" label="标题" min-width="200" show-overflow-tooltip />
        <el-table-column prop="nickname" label="作者" width="120" />
        <el-table-column prop="liked_count" label="点赞" width="80" />
        <el-table-column prop="comment_count" label="评论" width="80" />
        <el-table-column prop="collect_count" label="收藏" width="80" />
        <el-table-column prop="type" label="类型" width="80">
          <template #default="{ row }">
            {{ row.type === 'video' ? '视频' : row.type === 'image' ? '图文' : '普通' }}
          </template>
        </el-table-column>
        <el-table-column prop="publish_time" label="发布时间" width="160" />
      </el-table>
      
      <div v-if="awemes.length === 0 && !loading" class="text-center text-gray-400 py-8">
        暂无数据
      </div>
    </div>
  </div>
</template>