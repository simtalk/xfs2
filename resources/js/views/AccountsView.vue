<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { ElMessage } from 'element-plus'

const accounts = ref([])
const loading = ref(false)
const dialogVisible = ref(false)
const formData = ref({
  account_id: '',
  cookies: '',
  nickname: '',
  uid: ''
})

const fetchAccounts = async () => {
  loading.value = true
  try {
    const res = await fetch('/api/accounts')
    const data = await res.json()
    if (data.success) {
      accounts.value = data.data
    }
  } catch (e) {
    ElMessage.error('获取账号列表失败')
  } finally {
    loading.value = false
  }
}

const handleAdd = () => {
  formData.value = { account_id: '', cookies: '', nickname: '', uid: '' }
  dialogVisible.value = true
}

const submitForm = async () => {
  if (!formData.value.account_id || !formData.value.cookies) {
    ElMessage.warning('请填写账号ID和Cookies')
    return
  }
  
  try {
    const res = await fetch('/api/accounts', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(formData.value)
    })
    const data = await res.json()
    if (data.success) {
      ElMessage.success('账号添加成功')
      dialogVisible.value = false
      fetchAccounts()
    } else {
      ElMessage.error(data.message || '添加失败')
    }
  } catch (e) {
    ElMessage.error('添加账号失败')
  }
}

const deleteAccount = async (id: number) => {
  try {
    const res = await fetch(`/api/accounts/${id}`, { method: 'DELETE' })
    const data = await res.json()
    if (data.success) {
      ElMessage.success('删除成功')
      fetchAccounts()
    }
  } catch (e) {
    ElMessage.error('删除失败')
  }
}

onMounted(fetchAccounts)
</script>

<template>
  <div class="p-6">
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-2xl font-bold">账号管理</h1>
      <el-button type="primary" @click="handleAdd">添加账号</el-button>
    </div>

    <div v-loading="loading" class="bg-white rounded-lg shadow">
      <el-table :data="accounts" style="width: 100%">
        <el-table-column prop="account_id" label="账号ID" width="150" />
        <el-table-column prop="nickname" label="昵称" width="120" />
        <el-table-column prop="uid" label="UID" width="180" />
        <el-table-column prop="status" label="状态" width="100">
          <template #default="{ row }">
            <el-tag :type="row.status === 'active' ? 'success' : 'danger'">
              {{ row.status === 'active' ? '有效' : '无效' }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="created_at" label="添加时间" width="180" />
        <el-table-column label="操作" width="150">
          <template #default="{ row }">
            <el-button type="danger" size="small" @click="deleteAccount(row.id)">删除</el-button>
          </template>
        </el-table-column>
      </el-table>
      
      <div v-if="accounts.length === 0 && !loading" class="text-center text-gray-400 py-8">
        暂无账号，请添加
      </div>
    </div>

    <el-dialog v-model="dialogVisible" title="添加账号" width="500px">
      <el-form label-width="100px">
        <el-form-item label="账号ID" required>
          <el-input v-model="formData.account_id" placeholder="用于识别账号的唯一标识" />
        </el-form-item>
        <el-form-item label="Cookies" required>
          <el-input v-model="formData.cookies" type="textarea" :rows="4" placeholder="请粘贴小红书登录后的Cookies" />
        </el-form-item>
        <el-form-item label="昵称">
          <el-input v-model="formData.nickname" placeholder="账号昵称（可选）" />
        </el-form-item>
        <el-form-item label="UID">
          <el-input v-model="formData.uid" placeholder="用户UID（可选）" />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" @click="submitForm">确定</el-button>
      </template>
    </el-dialog>
  </div>
</template>