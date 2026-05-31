<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'

const router = useRouter()
const loading = ref(false)
const formData = ref({
  task_name: '',
  crawl_type: 'search',
  parameters: {
    keyword: '',
    aweme_id: '',
    user_id: '',
    max_pages: 5
  },
  schedule_enabled: false,
  schedule_type: 'once',
  schedule_interval_minutes: 60
})

const typeOptions = [
  { label: '关键词搜索', value: 'search', desc: '根据关键词搜索笔记和创作者' },
  { label: '笔记详情', value: 'detail', desc: '获取指定笔记的详细信息和评论' },
  { label: '创作者主页', value: 'creator', desc: '爬取指定创作者的所有作品和评论' }
]

const submitForm = async () => {
  if (!formData.value.task_name) {
    ElMessage.warning('请输入任务名称')
    return
  }
  
  if (formData.value.crawl_type === 'search' && !formData.value.parameters.keyword) {
    ElMessage.warning('请输入搜索关键词')
    return
  }
  
  if (formData.value.crawl_type === 'detail' && !formData.value.parameters.aweme_id) {
    ElMessage.warning('请输入笔记ID')
    return
  }
  
  if (formData.value.crawl_type === 'creator' && !formData.value.parameters.user_id) {
    ElMessage.warning('请输入用户ID')
    return
  }
  
  loading.value = true
  try {
    const res = await fetch('/api/tasks', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(formData.value)
    })
    const data = await res.json()
    if (data.success) {
      ElMessage.success('任务创建成功')
      router.push('/tasks')
    } else {
      ElMessage.error(data.message || '创建失败')
    }
  } catch (e) {
    ElMessage.error('创建任务失败')
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="p-6">
    <div class="flex items-center mb-6">
      <el-button @click="router.back()">返回</el-button>
      <h1 class="text-2xl font-bold ml-4">新建采集任务</h1>
    </div>

    <div class="bg-white rounded-lg shadow p-6 max-w-2xl">
      <el-form label-width="120px" v-loading="loading">
        <el-form-item label="任务名称" required>
          <el-input v-model="formData.task_name" placeholder="请输入任务名称" />
        </el-form-item>

        <el-form-item label="采集类型" required>
          <el-radio-group v-model="formData.crawl_type">
            <el-radio v-for="opt in typeOptions" :key="opt.value" :value="opt.value">
              {{ opt.label }}
              <div class="text-xs text-gray-500">{{ opt.desc }}</div>
            </el-radio>
          </el-radio-group>
        </el-form-item>

        <el-form-item v-if="formData.crawl_type === 'search'" label="搜索关键词" required>
          <el-input v-model="formData.parameters.keyword" placeholder="请输入要搜索的关键词" />
        </el-form-item>

        <el-form-item v-if="formData.crawl_type === 'detail'" label="笔记ID" required>
          <el-input v-model="formData.parameters.aweme_id" placeholder="请输入小红书笔记ID" />
          <div class="text-xs text-gray-500 mt-1">笔记ID可以在笔记链接中找到，如 xiaohongshu.com/explore/xxx 中的 xxx</div>
        </el-form-item>

        <el-form-item v-if="formData.crawl_type === 'creator'" label="用户ID" required>
          <el-input v-model="formData.parameters.user_id" placeholder="请输入小红书用户ID" />
          <div class="text-xs text-gray-500 mt-1">用户ID可以在用户主页链接中找到</div>
        </el-form-item>

        <el-form-item v-if="formData.crawl_type === 'search' || formData.crawl_type === 'creator'" label="最大页数">
          <el-input-number v-model="formData.parameters.max_pages" :min="1" :max="50" />
          <span class="text-gray-500 ml-2">页</span>
        </el-form-item>

        <el-form-item label="启用定时">
          <el-switch v-model="formData.schedule_enabled" />
        </el-form-item>

        <el-form-item v-if="formData.schedule_enabled" label="调度类型">
          <el-radio-group v-model="formData.schedule_type">
            <el-radio value="once">一次性</el-radio>
            <el-radio value="interval">间隔执行</el-radio>
          </el-radio-group>
        </el-form-item>

        <el-form-item v-if="formData.schedule_enabled && formData.schedule_type === 'interval'" label="间隔时间">
          <el-input-number v-model="formData.schedule_interval_minutes" :min="10" :max="1440" />
          <span class="text-gray-500 ml-2">分钟</span>
        </el-form-item>

        <el-form-item>
          <el-button type="primary" @click="submitForm">创建任务</el-button>
          <el-button @click="router.back()">取消</el-button>
        </el-form-item>
      </el-form>
    </div>
  </div>
</template>