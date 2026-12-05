import api from './api'

export const endpointService = {
  async getAll() {
    const { data } = await api.get('/endpoints')
    return data.data
  },

  async getById(id) {
    const { data } = await api.get(`/endpoints/${id}`)
    return data.data
  },

  async create(payload) {
    const { data } = await api.post('/endpoints', payload)
    return data.data
  },

  async update(id, payload) {
    const { data } = await api.patch(
      `/endpoints/${id}`,
      payload,
    )

    return data.data
  },

  async remove(id) {
    await api.delete(`/endpoints/${id}`)
  },

  async runCheck(id) {
    const { data } = await api.post(
      `/endpoints/${id}/check`,
      null,
      { timeout: 45000 },
    )

    return data.data
  },

  async getChecks(id, page = 1) {
    const { data } = await api.get(
      `/endpoints/${id}/checks`,
      {
        params: { page },
      },
    )

    return data
  },
}
