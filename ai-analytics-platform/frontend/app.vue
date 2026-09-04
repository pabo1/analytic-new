<script setup lang="ts">
import { nextTick, onMounted, ref } from 'vue'
import { UnauthenticatedError, laravelFetch, logout as doLogout, redirectToLogin } from '~/composables/useLaravelAuth'

type ChatMessage = {
  role: 'user' | 'assistant'
  text: string
  visualization?: 'bar' | 'pie' | 'table'
  data?: Record<string, unknown>[]
  dimensionKey?: string
  measureKey?: string
  error?: boolean
}

const messages = ref<ChatMessage[]>([])
const question = ref('')
const loading = ref(false)
const historyLoading = ref(true)
const scrollArea = ref<HTMLElement | null>(null)
const dark = ref(false)

const suggestions = [
  'Сколько позиций в каждом статусе?',
  'Распредели позиции по логистам',
  'Сколько позиций в группе A?',
]

type HistoryRow = {
  role: 'user' | 'assistant'
  text: string
  visualization: string | null
  cube_query: { measures?: string[]; dimensions?: string[] } | null
  data: Record<string, unknown>[] | null
  error: boolean
}

function toChatMessage(row: HistoryRow): ChatMessage {
  return {
    role: row.role,
    text: row.text,
    visualization: (row.visualization as ChatMessage['visualization']) ?? undefined,
    data: row.data ?? undefined,
    dimensionKey: row.cube_query?.dimensions?.[0],
    measureKey: row.cube_query?.measures?.[0],
    error: row.error,
  }
}

onMounted(async () => {
  try {
    const stored = localStorage.getItem('theme')
    dark.value = stored === 'dark' || (!stored && window.matchMedia('(prefers-color-scheme: dark)').matches)
  } catch {
    dark.value = false
  }
  applyTheme()

  // История принадлежит авторизованному пользователю (Laravel-сессия,
  // Sanctum SPA) - если сессии нет или истекла, отправляем на логин сразу,
  // не показывая пустой чат.
  try {
    const { messages: history } = await laravelFetch<{ messages: HistoryRow[] }>('/api/ai/history')
    messages.value = history.map(toChatMessage)
    scrollToBottom()
  } catch (e) {
    if (e instanceof UnauthenticatedError) {
      redirectToLogin()

      return
    }
    /* история - best effort за пределами auth-ошибки, не блокируем чат */
  } finally {
    historyLoading.value = false
  }
})

function applyTheme() {
  document.documentElement.classList.toggle('dark', dark.value)
  try {
    localStorage.setItem('theme', dark.value ? 'dark' : 'light')
  } catch {
    /* приватный режим браузера - переживём без сохранения */
  }
}

function toggleTheme() {
  dark.value = !dark.value
  applyTheme()
}

async function scrollToBottom() {
  await nextTick()
  scrollArea.value?.scrollTo({ top: scrollArea.value.scrollHeight, behavior: 'smooth' })
}

async function ask(text?: string) {
  const q = (text ?? question.value).trim()
  if (!q || loading.value) return

  messages.value.push({ role: 'user', text: q })
  question.value = ''
  loading.value = true
  scrollToBottom()

  try {
    const res = await laravelFetch<{
      comment: string
      visualization: 'bar' | 'pie' | 'table'
      cube_query: { measures: string[]; dimensions: string[] }
      data: Record<string, unknown>[]
    }>('/api/ai/ask', { method: 'POST', body: JSON.stringify({ question: q }) })

    messages.value.push({
      role: 'assistant',
      text: res.comment,
      visualization: res.visualization,
      data: res.data,
      dimensionKey: res.cube_query?.dimensions?.[0],
      measureKey: res.cube_query?.measures?.[0],
    })
  } catch (e) {
    if (e instanceof UnauthenticatedError) {
      redirectToLogin()

      return
    }
    messages.value.push({
      role: 'assistant',
      text: e instanceof Error ? e.message : 'Не удалось получить ответ. Попробуйте ещё раз.',
      error: true,
    })
  } finally {
    loading.value = false
    scrollToBottom()
  }
}
</script>

<template>
  <div class="flex h-screen flex-col bg-gray-50 text-gray-900 dark:bg-gray-950 dark:text-gray-100">
    <header
      class="flex h-14 shrink-0 items-center justify-between border-b border-gray-200 px-4 dark:border-gray-800"
    >
      <a href="/" class="flex items-center gap-2 font-semibold hover:opacity-80">
        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-600 text-white">AI</span>
        <span>AI-Аналитика</span>
      </a>
      <div class="flex items-center gap-1">
        <a
          href="/"
          class="rounded-full px-3 py-1.5 text-sm font-medium text-gray-600 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-800"
        >
          Дашборд iiko
        </a>
        <button
          type="button"
          class="rounded-full p-2 text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-800"
          :aria-label="dark ? 'Включить светлую тему' : 'Включить тёмную тему'"
          @click="toggleTheme"
        >
          <svg v-if="dark" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path d="M10 2a1 1 0 0 1 1 1v1a1 1 0 1 1-2 0V3a1 1 0 0 1 1-1Zm4.95 2.05a1 1 0 0 1 0 1.414l-.707.707a1 1 0 1 1-1.414-1.414l.707-.707a1 1 0 0 1 1.414 0ZM18 10a1 1 0 0 1-1 1h-1a1 1 0 1 1 0-2h1a1 1 0 0 1 1 1ZM4.464 4.464a1 1 0 0 1 1.414 0l.707.707A1 1 0 1 1 5.17 6.585l-.707-.707a1 1 0 0 1 0-1.414ZM10 6a4 4 0 1 0 0 8 4 4 0 0 0 0-8ZM4 10a1 1 0 0 1-1 1H2a1 1 0 1 1 0-2h1a1 1 0 0 1 1 1Zm1.879 3.536a1 1 0 0 1 0 1.414l-.707.707a1 1 0 1 1-1.414-1.414l.707-.707a1 1 0 0 1 1.414 0ZM10 16a1 1 0 0 1 1 1v1a1 1 0 1 1-2 0v-1a1 1 0 0 1 1-1Zm4.243-1.05a1 1 0 0 1 1.414 0l.707.707a1 1 0 1 1-1.414 1.414l-.707-.707a1 1 0 0 1 0-1.414Z"/>
          </svg>
          <svg v-else class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path d="M17.293 13.293A8 8 0 0 1 6.707 2.707a8.001 8.001 0 1 0 10.586 10.586Z"/>
          </svg>
        </button>
        <button
          type="button"
          class="rounded-full px-3 py-1.5 text-sm font-medium text-gray-600 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-800"
          @click="doLogout()"
        >
          Выйти
        </button>
      </div>
    </header>

    <main ref="scrollArea" class="chat-scroll flex-1 overflow-y-auto px-4 py-6">
      <div class="mx-auto flex max-w-2xl flex-col gap-4">
        <div v-if="!historyLoading && messages.length === 0" class="py-10 text-center">
          <p class="text-gray-500 dark:text-gray-400">
            Спросите про данные автозаказа — например:
          </p>
          <div class="mt-4 flex flex-wrap justify-center gap-2">
            <button
              v-for="s in suggestions"
              :key="s"
              type="button"
              class="rounded-full border border-gray-200 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
              @click="ask(s)"
            >
              {{ s }}
            </button>
          </div>
        </div>

        <ChatBubble v-for="(m, i) in messages" :key="i" v-bind="m" />
        <ChatSkeleton v-if="loading" />
      </div>
    </main>

    <footer class="shrink-0 border-t border-gray-200 p-4 dark:border-gray-800">
      <form class="mx-auto flex max-w-2xl gap-2" @submit.prevent="ask()">
        <input
          v-model="question"
          type="text"
          :disabled="loading"
          placeholder="Спросите про данные..."
          class="flex-1 rounded-full border border-gray-300 bg-white px-4 py-2 text-sm outline-none focus:border-indigo-500 disabled:opacity-60 dark:border-gray-700 dark:bg-gray-900"
        />
        <button
          type="submit"
          :disabled="loading || !question.trim()"
          class="rounded-full bg-indigo-600 px-4 py-2 text-sm font-medium text-white disabled:opacity-40"
        >
          Отправить
        </button>
      </form>
    </footer>
  </div>
</template>

<style>
/* Тонкий, некричащий скроллбар для ленты чата вместо стандартного толстого. */
.chat-scroll {
  scrollbar-width: thin;
  scrollbar-color: rgb(209 213 219) transparent; /* gray-300 */
}
.dark .chat-scroll {
  scrollbar-color: rgb(55 65 81) transparent; /* gray-700 */
}
.chat-scroll::-webkit-scrollbar {
  width: 6px;
}
.chat-scroll::-webkit-scrollbar-track {
  background: transparent;
}
.chat-scroll::-webkit-scrollbar-thumb {
  background-color: rgb(209 213 219);
  border-radius: 9999px;
}
.dark .chat-scroll::-webkit-scrollbar-thumb {
  background-color: rgb(55 65 81);
}
</style>
