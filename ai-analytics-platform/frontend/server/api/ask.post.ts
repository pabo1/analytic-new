// Прокси к n8n-агенту (п.4 ТЗ, шаг 2-3: "Nuxt пересылает запрос в Laravel API,
// Laravel инициирует webhook в n8n"). Laravel Core API пока не поднят - фронт
// идёт в n8n напрямую через этот серверный роут, чтобы URL/сеть n8n не были
// видны из браузера. Заменить на вызов Laravel, когда появится auth/история.
export default defineEventHandler(async (event) => {
  const { question } = await readBody<{ question?: string }>(event)

  if (!question || typeof question !== 'string' || !question.trim()) {
    throw createError({ statusCode: 400, statusMessage: 'Вопрос не должен быть пустым' })
  }

  const config = useRuntimeConfig()

  try {
    return await $fetch(config.n8nWebhookUrl, {
      method: 'POST',
      body: { question: question.trim() },
      timeout: 60000,
    })
  } catch (e: any) {
    throw createError({
      statusCode: 502,
      statusMessage: 'AI-агент не ответил: ' + (e?.message || 'неизвестная ошибка'),
    })
  }
})
