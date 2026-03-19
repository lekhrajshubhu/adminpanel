export const ADMINPANEL_ACCESS_TOKEN_KEY = 'adminpanel_access_token'
export const ADMINPANEL_USER_KEY = 'adminpanel_user'

export type AdminUser = {
  id: number | string
  name: string
  email: string
}

export const getAccessToken = (): string | null => {
  return localStorage.getItem(ADMINPANEL_ACCESS_TOKEN_KEY)
}

export const setAuthSession = (token: string, user: AdminUser): void => {
  localStorage.setItem(ADMINPANEL_ACCESS_TOKEN_KEY, token)
  localStorage.setItem(ADMINPANEL_USER_KEY, JSON.stringify(user))
}

export const clearAuthSession = (): void => {
  localStorage.removeItem(ADMINPANEL_ACCESS_TOKEN_KEY)
  localStorage.removeItem(ADMINPANEL_USER_KEY)
}
