// server/api/login.post.ts
export default defineEventHandler(async (event) => {
  const body = await readBody(event)
  
  try {
    const response = await $fetch('http://localhost:8080/api/login', {
      method: 'POST',
      body: body,
      headers: {
        'Content-Type': 'application/json'
      }
    })
    
    return response
  } catch (error: any) {
    throw createError({
      statusCode: error.status || 500,
      statusMessage: error.data?.message || 'Login failed'
    })
  }
})