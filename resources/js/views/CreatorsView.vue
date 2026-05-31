<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { ElMessage } from 'element-plus'

const creators = ref([])
const loading = ref(false)
const searchKeyword = ref('')
const selectedIds = ref<number[]>([])

const fetchCreators = async () => {
  loading.value = true
  try {
    const params = new URLSearchParams()
    if (searchKeyword.value) params.append('keyword', searchKeyword.value)
    
    const res = await fetch(`/api/data/creators?${params.toString()}`)
    const data = await res.json()
    if (data.success) {
      creators.value = data.data.data
    }
  } catch (e) {
    ElMessage.error('获取创作者列表失败')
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
    params.append('type', 'creators')
    selectedIds.value.forEach(id => params.append('ids[]', String(id)))
    
    window.open(`/api/data/export?${params.toString()}`, '_blank')
  } catch (e) {
    ElMessage.error('导出失败')
  }
}

const handleSelectionChange = (selection: any[]) => {
  selectedIds.value = selection.map(item => item.id)
}

const addToMonitor = async (creator: any) => {
  try {
    const res = await fetch('/api/monitor', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        user_id: creator.user_id,
        nickname: creator.nickname,
        avatar: creator.avatar,
        notify_enabled: true
      })
    })
    const data = await res.json()
    if (data.success) {
      ElMessage.success('已添加到监控')
    }
  } catch (e) {
    ElMessage.error('添加失败')
  }
}

onMounted(fetchCreators)
</script>

<template>
  <div class="p-6">
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-2xl font-bold">创作者管理</h1>
      <el-button @click="exportData" :disabled="selectedIds.length === 0">
        导出选中 ({{ selectedIds.length }})
      </el-button>
    </div>

    <div class="bg-white rounded-lg shadow p-4 mb-4">
      <el-input v-model="searchKeyword" placeholder="搜索创作者昵称" @keyup.enter="fetchCreators">
        <template #append>
          <el-button @click="fetchCreators">搜索</el-button>
        </template>
      </el-input>
    </div>

    <div v-loading="loading" class="bg-white rounded-lg shadow">
      <el-table :data="creators" @selection-change="handleSelectionChange" style="width: 100%">
        <el-table-column type="selection" width="55" />
        <el-table-column prop="avatar" label="头像" width="80">
          <template #default="{ row }">
            <img :src="row.avatar" class="w-10 h-10 rounded-full object-cover" />
          </template>
        </el-table-column>
        <el-table-column prop="nickname" label="昵称" width="150" />
        <el-table-column prop="followers_count" label="粉丝" width="100" sortable />
        <el-table-column prop="videos_count" label="作品数" width="100" />
        <el-table-column prop="signature" label="简介" min-width="200" show-overflow-tooltip />
        <el-table-column prop="ip_location" label="IP属地" width="100" />
        <el-table-column prop="is_verified" label="认证" width="80">
          <template #default="{ row }">
            <el-tag v-if="row.is_verified" type="success">已认证</el-tag>
            <span v-else class="text-gray-400">-</span>
          </template>
        </el-table-column>
        <el-table-column label="操作" width="150">
          <template #default="{ row }">
            <el-button size="small" @click="addToMonitor(row)">监控</el-button>
          </template>
        </el-table-column>
      </el-table>
      
      <div v-if="creators.length === 0 && !loading" class="text-center text-gray-400 py-8">
        暂无数据
      </div>
    </div>
  </div>
</template>