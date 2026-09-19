import { startCamera, stopCamera } from './camera.js';
import { loadFaceModels, detectFaces, assessFace } from './face-detection.js';
import { getRegisteredDescriptor, matchFace } from './face-match.js';
import { getLocation } from './gps.js';
import { toast } from './notifications.js';

const config = window.attendanceConfig;
const video = document.querySelector('#video');
const code = document.querySelector('#code');
const start = document.querySelector('#start');
const entry = document.querySelector('#entry');
const verify = document.querySelector('#verify');
const guide = document.querySelector('#faceGuide');
const message = document.querySelector('#message');
const status = document.querySelector('#status');
let lecture, storedDescriptor, timer, gpsPromise, gpsPosition;
let state = 'IDLE';
let scanInFlight = false;

const isCompleted = () => state === 'COMPLETED';
const stopScanning = (stopStream = false) => {
  if (timer) { clearInterval(timer); timer = null; }
  if (stopStream) stopCamera(video);
};

const setState = (text, valid = false) => {
  message.textContent = text;
  guide.classList.toggle('ready', valid);
  guide.classList.toggle('invalid', !valid);
};
const setStatus = text => status.textContent = text;

async function markAttendance(liveDescriptor, match) {
  setStatus('Face verified. Checking location...');
  const position = gpsPosition || await gpsPromise;
  const radians = value => value * Math.PI / 180;
  const a = Math.sin(radians(position.coords.latitude - lecture.latitude) / 2) ** 2 + Math.cos(radians(lecture.latitude)) * Math.cos(radians(position.coords.latitude)) * Math.sin(radians(position.coords.longitude - lecture.longitude) / 2) ** 2;
  const gpsDistance = 6371000 * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
  if (gpsDistance > lecture.radius) throw new Error('You are outside the attendance area.');
  toast('Location Verified', `${Math.round(gpsDistance)}m from the lecture location.`, 'location');
  const response = await fetch(`${config.base}/api/mark-attendance.php`, {
    method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': config.csrf },
    body: JSON.stringify({ lecture_id: lecture.id, latitude: position.coords.latitude, longitude: position.coords.longitude, live_descriptor: Array.from(liveDescriptor) })
  });
  let data;
  try { data = await response.json(); } catch { throw new Error('Attendance service returned an invalid response.'); }
  console.log('ATTENDANCE API RESPONSE:', data);
  console.log('ATTENDANCE SUCCESS:', data.success);
  console.log('ATTENDANCE MARKED:', data.attendance_marked);
  if (!(data.success && data.attendance_marked)) {
    if (data.already_marked) {
      state = 'COMPLETED'; stopScanning(true);
      setStatus('Attendance already registered'); setState('This lecture has already been marked.', true);
      toast('Attendance already registered', data.message || 'Your attendance has already been recorded.', 'info');
      return;
    }
    const error = new Error(data.message || data.error || 'Attendance could not be registered.');
    error.retryScan = data.message === 'Face Not Recognized.';
    throw error;
  }
  state = 'COMPLETED';
  stopScanning(true);
  toast('Location Verified', 'You are inside the attendance area.', 'location');
  guide.classList.remove('invalid'); guide.classList.add('success');
  setStatus('Attendance Registered Successfully'); setState(`Face verified - ${match.confidence.toFixed(1)}% confidence`, true);
  showSuccessScreen(data);
  toast('Attendance Registered Successfully', 'Attendance saved successfully.', 'success');
  if ('BroadcastChannel' in window) new BroadcastChannel('truemark-dashboard').postMessage({type:'attendance-marked',lectureId:lecture.id});
  console.log('Redirecting to student dashboard...');
  setTimeout(() => window.location.assign(`${config.base}/student/dashboard.php`), 1500);
}

function finishVerification() {
  state = 'COMPLETED';
  stopScanning(true);
}

function showSuccessScreen(data) {
  const escapeHtml = value => { const node = document.createElement('div'); node.textContent = String(value); return node.innerHTML; };
  verify.innerHTML = `<div class="text-center py-4"><div class="display-4 text-success mb-3" aria-hidden="true">&check;</div><h2 class="h3">Attendance Registered Successfully</h2><p class="mb-1"><strong>Lecture:</strong> ${escapeHtml(data.subject || data.lecture_name || 'Lecture')}</p><p class="mb-1"><strong>Date:</strong> ${escapeHtml(data.lecture_date || '')}</p><p class="mb-1"><strong>Time:</strong> ${escapeHtml((data.start_time || '').slice(0, 5))}</p><p class="mb-1"><strong>Face Verification:</strong> Verified</p><p class="mb-3"><strong>Location:</strong> Verified</p><p class="small-muted mb-0">Returning to dashboard...</p></div>`;
}

async function scan() {
  if (state !== 'SCANNING' || scanInFlight) return;
  scanInFlight = true;
  try {
    const result = assessFace(await detectFaces(video), video);
    if (state !== 'SCANNING') return;
    setState(result.message, result.ok);
    if (!result.ok) { setStatus('Align your face with the guide'); return; }
    state = 'PROCESSING';
    stopScanning();
    setStatus('Matching Face...');
    const match = matchFace(storedDescriptor, result.face.descriptor);
    console.log('Stored descriptor length:', storedDescriptor.length, 'Live descriptor length:', result.face.descriptor.length, 'Euclidean distance:', match.distance, 'Confidence:', match.confidence, 'Match result:', match.matched);
    if (!match.matched) {
      toast('Face Not Recognized', `Confidence ${match.confidence.toFixed(1)}%. Please align and try again.`, 'error');
      setState('Face not recognized - look straight ahead', false); setStatus('Recognizing...');
      setTimeout(() => { if (!isCompleted()) startScanning(); }, 1400); return;
    }
    toast('Face Verified', `${match.confidence.toFixed(1)}% confidence`, 'success');
    await markAttendance(result.face.descriptor, match);
  } catch (error) {
    if (!isCompleted()) {
      toast('Verification paused', error.message, 'error'); setState(error.message, false); setStatus('Recognizing...');
      if (state === 'PROCESSING' && error.retryScan) startScanning();
      else if (state === 'PROCESSING') { state = 'PAUSED'; stopScanning(true); }
    }
  } finally {
    scanInFlight = false;
  }
}

function startScanning() {
  if (isCompleted() || timer) return;
  state = 'SCANNING';
  timer = setInterval(scan, 250);
}

async function begin() {
  if (state !== 'IDLE') return;
  if (!/^\d{6}$/.test(code.value)) return toast('Enter attendance code', 'Use the six-digit code shown by your faculty.', 'error');
  start.disabled = true;
  try {
    const response = await fetch(`${config.base}/api/validate-code.php`, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': config.csrf }, body: JSON.stringify({ code: code.value }) });
    const data = await response.json(); if (!data.ok) throw new Error(data.error);
    lecture = data.lecture; entry.hidden = true; verify.hidden = false;
    setStatus('Loading secure face recognition...');
    setStatus('Starting camera and getting location...');
    gpsPromise = getLocation().then(position => { gpsPosition = position; toast('Location ready', `Accuracy ${Math.round(position.coords.accuracy)}m`, 'location'); return position; }).catch(error => { throw new Error('Unable to verify your location: '+error.message); });
    gpsPromise.catch(() => {});
    const cameraPromise = startCamera(video);
    const modelsPromise = loadFaceModels();
    const descriptorPromise = getRegisteredDescriptor(config.base);
    await Promise.all([cameraPromise, modelsPromise, descriptorPromise]).then(results => { storedDescriptor = results[2]; });
    setStatus('Recognizing...'); setState('Position your face inside the circle', false);
    startScanning();
  } catch (error) { state = 'IDLE'; start.disabled = false; toast('Unable to start verification', error.message, 'error'); }
}
start.addEventListener('click', begin);
code.addEventListener('keydown', event => { if (event.key === 'Enter') begin(); });
window.addEventListener('beforeunload', finishVerification);
