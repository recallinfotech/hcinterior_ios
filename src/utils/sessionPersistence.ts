/**
 * Durable multi-layer session persistence utility for Mobile (iOS WKWebView, Android WebView) & Web.
 * Ensures users remain logged in across app restarts, backgrounding, memory pressure, and OS sleep
 * until they explicitly click Logout.
 */

const DB_NAME = 'hc_crm_persistent_auth_v1';
const STORE_NAME = 'session_store';
const SESSION_KEY = 'active_session';
const COOKIE_NAME = 'hc_crm_session_bak';

export interface PersistedSession {
  token: string;
  userData: any | null;
  userId?: string;
  savedAt?: number;
}

let memorySession: PersistedSession | null = null;

function openAuthDb(): Promise<IDBDatabase | null> {
  return new Promise((resolve) => {
    try {
      if (typeof indexedDB === 'undefined') {
        resolve(null);
        return;
      }
      const req = indexedDB.open(DB_NAME, 1);
      req.onupgradeneeded = () => {
        try {
          const db = req.result;
          if (!db.objectStoreNames.contains(STORE_NAME)) {
            db.createObjectStore(STORE_NAME);
          }
        } catch {
          // ignore
        }
      };
      req.onsuccess = () => resolve(req.result);
      req.onerror = () => resolve(null);
    } catch {
      resolve(null);
    }
  });
}

async function writeIdbSession(payload: PersistedSession): Promise<void> {
  const db = await openAuthDb();
  if (!db) return;
  await new Promise<void>((resolve) => {
    try {
      const tx = db.transaction(STORE_NAME, 'readwrite');
      const store = tx.objectStore(STORE_NAME);
      store.put(payload, SESSION_KEY);
      tx.oncomplete = () => {
        try { db.close(); } catch { /* ignore */ }
        resolve();
      };
      tx.onerror = () => {
        try { db.close(); } catch { /* ignore */ }
        resolve();
      };
    } catch {
      try { db.close(); } catch { /* ignore */ }
      resolve();
    }
  });
}

async function readIdbSession(): Promise<PersistedSession | null> {
  const db = await openAuthDb();
  if (!db) return null;
  return await new Promise<PersistedSession | null>((resolve) => {
    try {
      const tx = db.transaction(STORE_NAME, 'readonly');
      const store = tx.objectStore(STORE_NAME);
      const req = store.get(SESSION_KEY);
      req.onsuccess = () => {
        try { db.close(); } catch { /* ignore */ }
        const val = req.result as PersistedSession | undefined;
        resolve(val && val.token ? val : null);
      };
      req.onerror = () => {
        try { db.close(); } catch { /* ignore */ }
        resolve(null);
      };
    } catch {
      try { db.close(); } catch { /* ignore */ }
      resolve(null);
    }
  });
}

async function deleteIdbSession(): Promise<void> {
  const db = await openAuthDb();
  if (!db) return;
  await new Promise<void>((resolve) => {
    try {
      const tx = db.transaction(STORE_NAME, 'readwrite');
      tx.objectStore(STORE_NAME).delete(SESSION_KEY);
      tx.oncomplete = () => {
        try { db.close(); } catch { /* ignore */ }
        resolve();
      };
      tx.onerror = () => {
        try { db.close(); } catch { /* ignore */ }
        resolve();
      };
    } catch {
      try { db.close(); } catch { /* ignore */ }
      resolve();
    }
  });
}

function writeCookieBackup(token: string, userId?: string): void {
  try {
    if (typeof document === 'undefined') return;
    const compact = encodeURIComponent(JSON.stringify({ token, userId: userId || '' }));
    if (compact.length > 3500) return;
    const isSecure = typeof window !== 'undefined' && window.location?.protocol === 'https:';
    document.cookie = `${COOKIE_NAME}=${compact}; Max-Age=315360000; Path=/; SameSite=Lax${isSecure ? '; Secure' : ''}`;
  } catch {
    // ignore on custom schemes if blocked
  }
}

function readCookieBackup(): { token: string; userId?: string } | null {
  try {
    if (typeof document === 'undefined' || !document.cookie) return null;
    const parts = document.cookie.split(';');
    for (const part of parts) {
      const trimmed = part.trim();
      if (trimmed.startsWith(`${COOKIE_NAME}=`)) {
        const rawVal = trimmed.slice(COOKIE_NAME.length + 1);
        if (!rawVal) return null;
        const parsed = JSON.parse(decodeURIComponent(rawVal));
        if (parsed && typeof parsed.token === 'string' && parsed.token.trim()) {
          return { token: parsed.token.trim(), userId: parsed.userId ? String(parsed.userId) : undefined };
        }
      }
    }
  } catch {
    // ignore
  }
  return null;
}

function clearCookieBackup(): void {
  try {
    if (typeof document === 'undefined') return;
    document.cookie = `${COOKIE_NAME}=; Max-Age=0; Path=/; SameSite=Lax`;
  } catch {
    // ignore
  }
}

function requestPersistentStorageQuota(): void {
  try {
    if (typeof navigator !== 'undefined' && navigator.storage && typeof navigator.storage.persist === 'function') {
      navigator.storage.persist().catch(() => {});
    }
  } catch {
    // ignore
  }
}

function syncToLocalStorage(token: string, userData: any | null, userId?: string): void {
  try {
    if (typeof localStorage === 'undefined') return;
    if (token) {
      localStorage.setItem('auth_token', token);
    }
    if (userData) {
      localStorage.setItem('user_data', JSON.stringify(userData));
      const resolvedId = userId || (userData.user_id !== undefined ? String(userData.user_id) : '');
      if (resolvedId) {
        localStorage.setItem('user_id', resolvedId);
      }
    } else if (userId) {
      localStorage.setItem('user_id', userId);
    }
  } catch {
    // ignore quota errors
  }
}

/**
 * Persist session synchronously across localStorage, cookie & memory, and asynchronously to IndexedDB.
 */
export function persistSession(token: string, userData: any | null): void {
  const cleanToken = String(token || '').trim();
  if (!cleanToken) return;

  const userId = userData?.user_id !== undefined && userData?.user_id !== null ? String(userData.user_id) : undefined;
  const payload: PersistedSession = {
    token: cleanToken,
    userData: userData || null,
    userId,
    savedAt: Date.now(),
  };

  memorySession = payload;
  syncToLocalStorage(cleanToken, userData || null, userId);
  writeCookieBackup(cleanToken, userId);
  requestPersistentStorageQuota();
  writeIdbSession(payload).catch(() => {});
}

/**
 * Synchronous best-effort token lookup across localStorage, memory cache, and cookie backup.
 */
export function getStoredAuthToken(): string {
  try {
    if (typeof localStorage !== 'undefined') {
      const lsToken = localStorage.getItem('auth_token');
      if (lsToken && lsToken.trim()) {
        return lsToken.trim();
      }
      const rawUserData = localStorage.getItem('user_data');
      if (rawUserData) {
        const u = JSON.parse(rawUserData);
        const derived = String(u?.token || u?.auth_token || u?.access_token || '').trim();
        if (derived) {
          localStorage.setItem('auth_token', derived);
          return derived;
        }
      }
    }
  } catch {
    // ignore
  }

  if (memorySession?.token) {
    syncToLocalStorage(memorySession.token, memorySession.userData, memorySession.userId);
    return memorySession.token;
  }

  const cookieBak = readCookieBackup();
  if (cookieBak?.token) {
    if (typeof localStorage !== 'undefined') {
      localStorage.setItem('auth_token', cookieBak.token);
      if (cookieBak.userId) localStorage.setItem('user_id', cookieBak.userId);
    }
    return cookieBak.token;
  }

  return '';
}

/**
 * Restore session synchronously if localStorage has it, or asynchronously from IndexedDB / cookie backup
 * if iOS WKWebView or browser evicted localStorage while the user never logged out.
 */
export async function restorePersistedSession(): Promise<PersistedSession | null> {
  try {
    if (typeof localStorage !== 'undefined') {
      const lsToken = localStorage.getItem('auth_token');
      const lsUserRaw = localStorage.getItem('user_data');
      if (lsToken && lsToken.trim() && lsUserRaw) {
        const parsedUser = JSON.parse(lsUserRaw);
        const session: PersistedSession = {
          token: lsToken.trim(),
          userData: parsedUser,
          userId: parsedUser?.user_id !== undefined ? String(parsedUser.user_id) : undefined,
        };
        memorySession = session;
        // Backfill IndexedDB & cookie for older logins that predated sessionPersistence
        writeCookieBackup(session.token, session.userId);
        requestPersistentStorageQuota();
        writeIdbSession(session).catch(() => {});
        return session;
      }
    }
  } catch {
    // fall through to backup layers
  }

  if (memorySession?.token && memorySession?.userData) {
    syncToLocalStorage(memorySession.token, memorySession.userData, memorySession.userId);
    return memorySession;
  }

  const idbSession = await readIdbSession();
  if (idbSession && idbSession.token && idbSession.userData) {
    memorySession = idbSession;
    syncToLocalStorage(idbSession.token, idbSession.userData, idbSession.userId);
    writeCookieBackup(idbSession.token, idbSession.userId);
    requestPersistentStorageQuota();
    return idbSession;
  }

  return null;
}

/**
 * Clear ALL session layers ONLY when the user explicitly triggers Logout.
 */
export async function clearPersistedSession(): Promise<void> {
  memorySession = null;
  clearCookieBackup();
  try {
    if (typeof localStorage !== 'undefined') {
      localStorage.removeItem('auth_token');
      localStorage.removeItem('user_data');
      localStorage.removeItem('user_id');
    }
  } catch {
    // ignore
  }
  await deleteIdbSession();
}
