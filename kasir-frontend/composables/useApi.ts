// composables/useApi.ts
export const useApi = () => {
  const baseURL = '/api' // Sesuaikan dengan base URL API Anda

  const post = async (endpoint: string, data: any) => {
    try {
      const response = await $fetch(`${baseURL}${endpoint}`, {
        method: 'POST',
        body: data,
        headers: {
          'Content-Type': 'application/json'
        }
      })
      return response
    } catch (error) {
      throw error
    }
  }

  const get = async (endpoint: string) => {
    try {
      const response = await $fetch(`${baseURL}${endpoint}`)
      return response
    } catch (error) {
      throw error
    }
  }

  return {
    post,
    get
  }
}