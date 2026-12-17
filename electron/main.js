'use strict';

const { app, BrowserWindow, shell } = require('electron');
const path = require('node:path');

function targetUrl() {
  const configured = (process.env.PROMA_PAY_URL || 'http://127.0.0.1:8000').trim();
  let parsed;
  try {
    parsed = new URL(configured);
  } catch (_) {
    throw new Error('PROMA_PAY_URL must be a valid HTTP or HTTPS URL.');
  }
  if (!['http:', 'https:'].includes(parsed.protocol) || parsed.username || parsed.password) {
    throw new Error('PROMA_PAY_URL must use HTTP or HTTPS and must not contain credentials.');
  }
  return parsed;
}

function openExternalUrl(rawUrl) {
  try {
    const parsed = new URL(rawUrl);
    if (['http:', 'https:'].includes(parsed.protocol) && !parsed.username && !parsed.password) {
      shell.openExternal(parsed.toString());
    }
  } catch (_) {
    // Ignore malformed or non-web URLs from untrusted page content.
  }
}

async function createWindow() {
  const target = targetUrl();
  const window = new BrowserWindow({
    width: 1440,
    height: 960,
    minWidth: 960,
    minHeight: 640,
    show: false,
    webPreferences: {
      preload: path.join(__dirname, 'preload.js'),
      contextIsolation: true,
      nodeIntegration: false,
      sandbox: true,
      webSecurity: true,
    },
  });

  window.once('ready-to-show', () => window.show());
  window.webContents.setWindowOpenHandler(({ url }) => {
    openExternalUrl(url);
    return { action: 'deny' };
  });
  window.webContents.on('will-navigate', (event, rawUrl) => {
    let destination;
    try {
      destination = new URL(rawUrl);
    } catch (_) {
      event.preventDefault();
      return;
    }
    if (destination.origin !== target.origin) {
      event.preventDefault();
      openExternalUrl(destination.toString());
    }
  });
  window.webContents.on('will-attach-webview', (event) => event.preventDefault());
  await window.loadURL(target.toString());
}

app.whenReady().then(async () => {
  try {
    await createWindow();
  } catch (error) {
    console.error(error.message);
    app.quit();
  }
  app.on('activate', () => {
    if (BrowserWindow.getAllWindows().length === 0) createWindow().catch(() => app.quit());
  });
});

app.on('window-all-closed', () => {
  if (process.platform !== 'darwin') app.quit();
});
