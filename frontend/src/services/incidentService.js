import api from './api'

export const incidentService = {
  async getAll() {
    const { data } = await api.get('/incidents')

    return data.data
  },
}