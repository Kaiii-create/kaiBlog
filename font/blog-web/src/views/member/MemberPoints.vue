<template>
  <div class="member-points-page">
    <div class="points-summary-grid">
      <div class="summary-card glass-card">
        <span class="summary-label">当前积分</span>
        <strong>{{ summary.points }}</strong>
      </div>
      <div class="summary-card glass-card">
        <span class="summary-label">今日签到奖励</span>
        <strong>+{{ summary.signin_points }}</strong>
      </div>
      <div class="summary-card glass-card">
        <span class="summary-label">累计签到天数</span>
        <strong>{{ summary.total_signin_days }}</strong>
      </div>
      <div class="summary-card glass-card">
        <span class="summary-label">今日状态</span>
        <strong :class="{ 'signed-text': summary.signed_in_today }">
          {{ summary.signed_in_today ? '已签到' : '未签到' }}
        </strong>
      </div>
    </div>

    <div class="points-main-grid">
      <div class="calendar-card glass-card">
        <div class="section-head">
          <h2 class="page-section-title gradient-text">签到日历</h2>
          <el-button
            class="gradient-btn"
            :disabled="summary.signed_in_today"
            :loading="signing"
            @click="handleSignin"
          >
            {{ summary.signed_in_today ? '今日已签到' : `立即签到 +${summary.signin_points}` }}
          </el-button>
        </div>

        <div class="calendar-legend">
          <span><i class="legend-dot is-signed" /> 已签到</span>
          <span><i class="legend-dot is-today" /> 今天</span>
        </div>

        <el-config-provider :locale="zhCn">
          <el-calendar v-model="calendarDate">
            <template #header>
              <div class="calendar-header">
                <div class="calendar-title">{{ formatCalendarTitle(calendarDate) }}</div>
                <div class="calendar-actions">
                  <el-button size="small" @click="changeMonth(-1)">上个月</el-button>
                  <el-button size="small" @click="goToday">今天</el-button>
                  <el-button size="small" @click="changeMonth(1)">下个月</el-button>
                </div>
              </div>
            </template>

            <template #date-cell="{ data }">
              <div
                class="calendar-cell"
                :class="{
                  'is-signed': signedDateSet.has(data.day),
                  'is-today': data.day === todayString,
                }"
              >
                <span class="calendar-day">{{ extractDay(data.day) }}</span>
                <span v-if="signedDateSet.has(data.day)" class="calendar-badge">✓</span>
              </div>
            </template>
          </el-calendar>
        </el-config-provider>
      </div>

      <div class="records-card glass-card">
        <h2 class="page-section-title gradient-text">积分记录</h2>

        <el-tabs v-model="activeTab" class="points-tabs">
          <el-tab-pane label="签到记录" name="signin">
            <div v-if="signinLoading" class="loading-block">
              <el-skeleton animated :count="4" />
            </div>
            <div v-else-if="signinHistoryLogs.length" class="record-list">
              <div v-for="item in signinHistoryLogs" :key="item.id" class="record-item">
                <div>
                  <div class="record-title">{{ item.sign_date }}</div>
                  <div class="record-desc">{{ item.remark || '每日签到' }}</div>
                </div>
                <div class="record-score is-plus">+{{ item.points_reward }}</div>
              </div>
            </div>
            <el-empty v-else description="暂无签到记录" />
          </el-tab-pane>

          <el-tab-pane label="积分流水" name="points">
            <div v-if="pointsLoading" class="loading-block">
              <el-skeleton animated :count="4" />
            </div>
            <div v-else-if="pointsLogs.length" class="record-list">
              <div v-for="item in pointsLogs" :key="item.id" class="record-item">
                <div>
                  <div class="record-title">{{ formatPointsType(item.change_type) }}</div>
                  <div class="record-desc">{{ item.remark || item.created_at || '-' }}</div>
                </div>
                <div class="record-score" :class="{ 'is-plus': Number(item.change_amount) >= 0, 'is-minus': Number(item.change_amount) < 0 }">
                  {{ Number(item.change_amount) > 0 ? '+' : '' }}{{ item.change_amount }}
                </div>
              </div>
            </div>
            <el-empty v-else description="暂无积分记录" />
          </el-tab-pane>
        </el-tabs>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { ElConfigProvider, ElMessage } from 'element-plus'
import zhCn from 'element-plus/es/locale/lang/zh-cn'
import { userApi } from '../../api'
import { useUserStore } from '../../stores/user'

const userStore = useUserStore()
const today = new Date()
const todayString = formatDate(today)

const activeTab = ref('signin')
const calendarDate = ref(new Date())
const signing = ref(false)
const signinLoading = ref(false)
const pointsLoading = ref(false)

const summary = reactive({
  points: 0,
  signin_points: 0,
  signed_in_today: false,
  today_signin_reward: 0,
  last_signin_at: '',
  total_signin_days: 0,
})

const calendarSigninLogs = ref([])
const signinHistoryLogs = ref([])
const pointsLogs = ref([])
const signedDateSet = computed(() => new Set(calendarSigninLogs.value.map((item) => item.sign_date)))

onMounted(async () => {
  await Promise.all([
    loadSummary(),
    loadCalendarSigninLogs(),
    loadSigninHistoryLogs(),
    loadPointsLogs(),
  ])
})

watch(calendarDate, async () => {
  await loadCalendarSigninLogs()
})

async function loadSummary() {
  try {
    const res = await userApi.getPointsSummary()
    Object.assign(summary, res.data || {})
    if (userStore.userInfo) {
      userStore.setUserInfo({
        ...userStore.userInfo,
        points: Number(res.data?.points || 0),
      })
    }
  } catch (error) {
    ElMessage.error(error?.message || '获取积分信息失败')
  }
}

async function loadCalendarSigninLogs() {
  signinLoading.value = true
  try {
    const { startDate, endDate } = getMonthRange(calendarDate.value)
    const res = await userApi.getSigninLogs({
      page: 1,
      page_size: 100,
      start_date: startDate,
      end_date: endDate,
    })
    calendarSigninLogs.value = res.data?.list || []
  } catch (error) {
    calendarSigninLogs.value = []
    ElMessage.error(error?.message || '获取签到记录失败')
  } finally {
    signinLoading.value = false
  }
}

async function loadSigninHistoryLogs() {
  try {
    const res = await userApi.getSigninLogs({ page: 1, page_size: 20 })
    signinHistoryLogs.value = res.data?.list || []
  } catch (error) {
    signinHistoryLogs.value = []
    ElMessage.error(error?.message || '获取签到历史失败')
  }
}

async function loadPointsLogs() {
  pointsLoading.value = true
  try {
    const res = await userApi.getPointsLogs({ page: 1, page_size: 20 })
    pointsLogs.value = res.data?.list || []
  } catch (error) {
    pointsLogs.value = []
    ElMessage.error(error?.message || '获取积分记录失败')
  } finally {
    pointsLoading.value = false
  }
}

async function handleSignin() {
  signing.value = true
  try {
    const res = await userApi.signin()
    Object.assign(summary, res.data || {})
    await Promise.all([loadCalendarSigninLogs(), loadSigninHistoryLogs(), loadPointsLogs()])
    if (userStore.userInfo) {
      userStore.setUserInfo({
        ...userStore.userInfo,
        points: Number(res.data?.points || 0),
      })
    }
    ElMessage.success(res.message || '签到成功')
  } catch (error) {
    if (error?.data) {
      Object.assign(summary, error.data)
    }
    ElMessage.error(error?.message || '签到失败')
  } finally {
    signing.value = false
  }
}

function changeMonth(offset) {
  const current = new Date(calendarDate.value)
  calendarDate.value = new Date(current.getFullYear(), current.getMonth() + offset, 1)
}

function goToday() {
  calendarDate.value = new Date()
}

function getMonthRange(date) {
  const current = new Date(date)
  const start = new Date(current.getFullYear(), current.getMonth(), 1)
  const end = new Date(current.getFullYear(), current.getMonth() + 1, 0)
  return {
    startDate: formatDate(start),
    endDate: formatDate(end),
  }
}

function formatDate(date) {
  const year = date.getFullYear()
  const month = `${date.getMonth() + 1}`.padStart(2, '0')
  const day = `${date.getDate()}`.padStart(2, '0')
  return `${year}-${month}-${day}`
}

function formatCalendarTitle(dateValue) {
  const date = new Date(dateValue)
  if (Number.isNaN(date.getTime())) {
    return ''
  }
  return `${date.getFullYear()} 年 ${date.getMonth() + 1} 月`
}

function extractDay(dateText) {
  return dateText.split('-').pop()
}

function formatPointsType(type) {
  const map = {
    signin: '每日签到',
    unlock: '内容解锁',
    admin_adjust: '后台调整',
    comment: '评论奖励',
    reward: '奖励发放',
  }
  return map[type] || '积分变动'
}
</script>

<style scoped lang="scss">
.member-points-page {
  display: flex;
  flex-direction: column;
  gap: 24px;
}

.points-summary-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 16px;
}

.summary-card {
  padding: 24px;
  display: flex;
  flex-direction: column;
  gap: 10px;

  strong {
    font-size: 30px;
    line-height: 1;
  }
}

.summary-label {
  color: var(--color-text-secondary);
  font-size: 13px;
}

.signed-text {
  color: #22c55e;
}

.points-main-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.25fr) minmax(360px, 0.95fr);
  gap: 24px;
}

.calendar-card,
.records-card {
  padding: 28px;
}

.section-head {
  display: flex;
  justify-content: space-between;
  gap: 16px;
  align-items: center;
  margin-bottom: 18px;
}

.calendar-legend {
  display: flex;
  gap: 18px;
  margin-bottom: 12px;
  color: var(--color-text-secondary);
  font-size: 13px;
}

.legend-dot {
  width: 10px;
  height: 10px;
  display: inline-block;
  border-radius: 999px;
  margin-right: 6px;
  vertical-align: middle;
}

.legend-dot.is-signed {
  background: #22c55e;
}

.legend-dot.is-today {
  background: #3b82f6;
}

.calendar-header {
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.calendar-title {
  font-size: 28px;
  font-weight: 700;
  color: var(--color-text);
}

.calendar-actions {
  display: flex;
  gap: 8px;
}

.calendar-cell {
  position: relative;
  min-height: 72px;
  padding: 10px 8px;
  border-radius: 12px;
  display: flex;
  flex-direction: column;
  justify-content: flex-start;
  transition: background 0.2s ease, outline-color 0.2s ease;
}

.calendar-cell.is-signed {
  background: rgba(34, 197, 94, 0.12);
}

.calendar-cell.is-today {
  outline: 1px solid rgba(59, 130, 246, 0.45);
  outline-offset: -1px;
}

.calendar-day {
  font-weight: 600;
  font-size: 20px;
}

.calendar-badge {
  position: absolute;
  right: 8px;
  bottom: 8px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 20px;
  height: 20px;
  border-radius: 999px;
  font-size: 13px;
  font-weight: 700;
  line-height: 1;
  color: #16a34a;
  background: rgba(34, 197, 94, 0.16);
  border: 1px solid rgba(34, 197, 94, 0.24);
}

.points-tabs {
  margin-top: 16px;
}

.loading-block {
  padding-top: 8px;
}

.record-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.record-item {
  display: flex;
  justify-content: space-between;
  gap: 16px;
  padding: 16px 0;
  border-bottom: 1px solid rgba(148, 163, 184, 0.14);
}

.record-item:last-child {
  border-bottom: none;
}

.record-title {
  font-weight: 600;
  margin-bottom: 4px;
}

.record-desc {
  color: var(--color-text-secondary);
  font-size: 13px;
}

.record-score {
  font-weight: 700;
  font-size: 18px;
  white-space: nowrap;
}

.record-score.is-plus {
  color: #22c55e;
}

.record-score.is-minus {
  color: #f97316;
}

:deep(.el-calendar-table th) {
  text-align: center;
}

@media (max-width: 1200px) {
  .points-summary-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .points-main-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 768px) {
  .points-summary-grid {
    grid-template-columns: 1fr;
  }

  .calendar-card,
  .records-card {
    padding: 22px;
  }

  .section-head,
  .calendar-header {
    flex-direction: column;
    align-items: flex-start;
  }

  .calendar-actions {
    flex-wrap: wrap;
  }

  .calendar-title {
    font-size: 24px;
  }

  .calendar-cell {
    min-height: 62px;
    padding: 8px 6px;
  }

  .calendar-day {
    font-size: 16px;
  }

  .calendar-badge {
    right: 6px;
    bottom: 6px;
    height: 20px;
    width: 20px;
    font-size: 12px;
  }
}
</style>
