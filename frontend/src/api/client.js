import axios from 'axios'

const client = axios.create({
  baseURL: '/api',
  headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' }
})

// Attach token from localStorage
client.interceptors.request.use(cfg => {
  const token = localStorage.getItem('vibo_token')
  if (token) cfg.headers.Authorization = `Bearer ${token}`
  return cfg
})

// On 401, clear token and redirect to login
client.interceptors.response.use(
  res => res,
  err => {
    if (err.response && err.response.status === 401) {
      const requestUrl = err.config?.url || ''
      localStorage.removeItem('vibo_token')
      if (requestUrl.endsWith('/me')) {
        return Promise.reject(err)
      }
      // Only redirect if not already on auth page
      if (!window.location.pathname.startsWith('/welcome') && window.location.pathname !== '/') {
        window.location.href = '/welcome'
      }
    }
    return Promise.reject(err)
  }
)

export default client
