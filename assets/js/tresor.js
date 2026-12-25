/* Verwahrt den GitHub-Schlüssel auf diesem Gerät, verschlüsselt mit dem Passwort der Verwaltung. */
const KEY = 'coconut-tresor', ROUNDS = 600000;
const b64 = b => btoa(String.fromCharCode(...new Uint8Array(b))), raw = s => Uint8Array.from(atob(s), c => c.charCodeAt(0));
const derive = async (password, salt) => crypto.subtle.deriveKey({ name: 'PBKDF2', hash: 'SHA-256', salt, iterations: ROUNDS }, await crypto.subtle.importKey('raw', new TextEncoder().encode(password.normalize('NFC')), 'PBKDF2', false, ['deriveKey']), { name: 'AES-GCM', length: 256 }, false, ['encrypt', 'decrypt']);
const read = () => { try { return JSON.parse(localStorage.getItem(KEY)); } catch { return null; } };

export const hasKey = () => !!read()?.data;
export const forgetKey = () => localStorage.removeItem(KEY);
export const lockKey = async (token, password) => {
  const salt = crypto.getRandomValues(new Uint8Array(16)), iv = crypto.getRandomValues(new Uint8Array(12));
  const data = await crypto.subtle.encrypt({ name: 'AES-GCM', iv }, await derive(password, salt), new TextEncoder().encode(token));
  localStorage.setItem(KEY, JSON.stringify({ salt: b64(salt), iv: b64(iv), data: b64(data) }));
};
export const unlockKey = async password => {
  const v = read();
  try { return new TextDecoder().decode(await crypto.subtle.decrypt({ name: 'AES-GCM', iv: raw(v.iv) }, await derive(password, raw(v.salt)), raw(v.data))); } catch { throw new Error('Das Passwort stimmt nicht.'); }
};
