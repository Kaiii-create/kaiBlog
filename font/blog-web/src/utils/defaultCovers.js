import cover1 from '../assets/covers/cover-1.jpg'
import cover2 from '../assets/covers/cover-2.jpg'
import cover3 from '../assets/covers/cover-3.svg'
import cover4 from '../assets/covers/cover-4.svg'
import cover5 from '../assets/covers/cover-5.svg'
import cover6 from '../assets/covers/cover-6.svg'
import tutorialMysql from '../assets/covers/tutorial-mysql.svg'
import tutorialRedis from '../assets/covers/tutorial-redis.svg'
import tutorialCode from '../assets/covers/tutorial-code.svg'

export const DEFAULT_COVERS = [cover1, cover2, cover3, cover4, cover5, cover6]
export const DEFAULT_TUTORIAL_COVERS = [tutorialCode, cover1, cover2]

function hashString(input = '') {
  let hash = 0
  const str = String(input)
  for (let i = 0; i < str.length; i += 1) {
    hash = (hash * 31 + str.charCodeAt(i)) >>> 0
  }
  return hash
}

/**
 * 基于文章 ID 或标题稳定分配一张蓝白默认封面图，保证相邻卡片有区分度且刷新不闪烁。
 */
export function getFallbackCover(article = {}) {
  const seed = article?.id ?? article?.slug ?? article?.title ?? 'kai-blog'
  const index = typeof seed === 'number'
    ? Math.abs(seed) % DEFAULT_COVERS.length
    : hashString(seed) % DEFAULT_COVERS.length
  return DEFAULT_COVERS[index]
}

/**
 * 按教程主题关键词（MySQL / Redis 等）自动匹配专属蓝白封面图。
 */
export function getTutorialCover(tutorial = {}) {
  const text = `${tutorial?.title || ''} ${tutorial?.category?.name || ''} ${tutorial?.slug || ''}`.toLowerCase()
  if (text.includes('mysql') || text.includes('sql') || text.includes('数据库')) {
    return tutorialMysql
  }
  if (text.includes('redis') || text.includes('缓存')) {
    return tutorialRedis
  }
  const seed = tutorial?.id ?? tutorial?.title ?? 'tutorial'
  const index = typeof seed === 'number'
    ? Math.abs(seed) % DEFAULT_TUTORIAL_COVERS.length
    : hashString(seed) % DEFAULT_TUTORIAL_COVERS.length
  return DEFAULT_TUTORIAL_COVERS[index]
}
