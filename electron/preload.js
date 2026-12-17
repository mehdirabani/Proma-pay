'use strict';

const { contextBridge } = require('electron');

contextBridge.exposeInMainWorld('promaDesktop', Object.freeze({
  isDesktop: true,
  platform: process.platform,
}));
