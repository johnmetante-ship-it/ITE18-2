// @vitest-environment jsdom
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { getToken, setToken } from './api'

describe('API token helpers', () => {
  beforeEach(() => {
    localStorage.clear()
    vi.restoreAllMocks()
  })

  it('stores and retrieves a bearer token', () => {
    setToken('test-token')
    expect(getToken()).toBe('test-token')

    setToken('')
    expect(getToken()).toBe('')
  })

  it('sends the configured bearer token and JSON body', async () => {
    setToken('secret-token')

    const fetchMock = vi.spyOn(globalThis, 'fetch').mockResolvedValue({
      ok: true,
      json: async () => ({ ok: true }),
    })

    const { api } = await import('./api')
    await api.updateProfile({ name: 'Test User' })

    expect(fetchMock).toHaveBeenCalledWith(
      '/api/profile',
      expect.objectContaining({
        method: 'PUT',
        headers: expect.objectContaining({
          Authorization: 'Bearer secret-token',
          'Content-Type': 'application/json',
        }),
      })
    )
  })
})
