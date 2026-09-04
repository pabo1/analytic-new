// Проксирует в Core API (Laravel, analytic-new/routes/api.php) - он
// маршрутизирует в n8n и пишет историю (п.2, п.4 ТЗ). Раньше шло прямо в
// n8n; теперь n8n вызывает только сам Laravel, с фронта не виден.
export default defineEventHandler(async (event) => {
  const { question, sessionId } = await readBody<{ question?: string; sessionId?: string }>(event)

  if (!question || typeof question !== 'string' || !question.trim()) {
    throw createError({ statusCode: 400, statusMessage: 'Вопрос не должен быть пустым' })
  }
  if (!sessionId) {
    throw createError({ statusCode: 400, statusMessage: 'Не передан sessionId' })
  }

  const config = useRuntimeConfig()

  try {
    return await $fetch(`${config.laravelApiBaseUrl}/ai/ask`, {
      method: 'POST',
      body: { question: question.trim(), session_id: sessionId },
      timeout: 60000,
    })
  } catch (e: any) {
    throw createError({
      statusCode: 502,
      statusMessage: e?.data?.comment || e?.message || 'Core API не ответил',
    })
  }
})
