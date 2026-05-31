<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { ElMessage } from 'element-plus'

const comments = ref([])
const loading = ref(false)
const filters = ref({
  keyword: '',
  aweme_id: '',
  user_id: ''
})
const selectedIds = ref<number[]>([])

const fetchComments = async () => {
  loading.value = true
  try {
    const params = new URLSearchParams()
    if (filters.value.keyword) params.append('keyword', filters.value.keyword)
    if (filters.value.aweme_id) params.append('aweme_id', filters.value.aweme_id)
    if (filters.value.user_id) params.append('user_id', filters.value.user_id)
    
    const res = await fetch(`/api/data/comments?${params.toString()}`)
    const data = await res.json()
    if (data.success) {
      comments.value = data.data.data
    }
  } catch (e) {
    ElMessage.error('获取评论列表失败')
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
    params.append('type', 'comments')
    selectedIds.value.forEach(id => params.append('ids[]', String(id)))
    
    window.open(`/api/data/export?${params.toString()}`, '_blank')
  } catch (e) {
    ElMessage.error('导出失败')
  }
}

const handleSelectionChange = (selection: any[]) => {
  selectedIds.value = selection.map(item => item.id)
}

onMounted(fetchComments)
</script>

<template>
  <div class="p-6">
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-2xl font-bold">评论管理</h1>
      <el-button @click="exportData" :disabled="selectedIds.length === 0">
        导出选中 ({{ selectedIds.length }})
      </el-button>
    </div>

    <div class="bg-white rounded-lg shadow p-4 mb-4">
      <el-form :inline="true" :model="filters">
        <el-form-item label="关键词">
          <el-input v-model="filters.keyword" placeholder="评论内容关键词" clearable />
        </el-form-item>
        <el-form-item label="笔记ID">
          <el-input v-model="filters.aweme_id" placeholder="笔记ID" clearable />
        </el-form-item>
        <el-form-item label="用户ID">
          <el-input v-model="filters.user_id" placeholder="用户ID" clearable />
        </el-form-item>
        <el-form-item>
          <el-button type="primary" @click="fetchComments">筛选</el-button>
          <el-button @click="filters = { keyword: '', aweme_id: '', user_id: '' }; fetchComments()">重置</el-button>
        </el-form-item>
      </el-form>
    </div>

    <div v-loading="loading" class="bg-white rounded-lg shadow">
      <el-table :data="comments" @selection-change="handleSelectionChange" style="width: 100%">
        <el-table-column type="selection" width="55" />
        <el-table-column prop="comment_id" label="评论ID" width="200" show-overflow-tooltip />
        <el-table-column prop="nickname" label="用户" width="120" />
        <el-table-column prop="content" label="评论内容" min-width="300" show-overflow-tooltip />
        <el-table-column prop="liked_count" label="点赞" width="80" />
        <el-table-column prop="sub_comment_count" label="回复" width="80" />
        <el-table-column prop="ip_location" label="IP属地" width="100" />
        <el-table-column prop="create_time" label="时间" width="160" />
      </el-table>
      
      <div v-if="comments.length === 0 && !loading" class="text-center text-gray-400 py-8">
        暂无数据
      </div>
    </div>
  </div>
</template>