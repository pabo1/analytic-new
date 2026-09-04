// История чата за сессию - подгружается при открытии страницы (п.2 ТЗ:
// "история чатов"). Проксирует Core API так же, как /api/ask.
export default defineEventHandler(async (event) => {
  const sessionId = getQuery(event).sessionId as string | undefined

  if (!sessionId) {
    throw createError({ statusCode: 400, statusMessage: 'Не передан sessionId' })
  }

  const config = useRuntimeConfig()

  try {
    return await $fetch<{ messages: unknown[] }>(`${config.laravelApiBaseUrl}/ai/history`, {
      query: { session_id: sessionId },
      timeout: 15000,
    })
  } catch (e: any) {
    // История - best effort: если Core API недоступен, просто открываем пустой чат.
    return { messages: [] }
  }
})
