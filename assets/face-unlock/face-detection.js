const options = () => new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.55 });

export async function loadFaceModels() {
  const base = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.13/model';
  await Promise.all(['tinyFaceDetector', 'faceLandmark68Net', 'faceRecognitionNet'].map(name => faceapi.nets[name].loadFromUri(base)));
}

export async function detectFaces(video) {
  return faceapi.detectAllFaces(video, options()).withFaceLandmarks().withFaceDescriptors();
}

function brightness(video) {
  const canvas = document.createElement('canvas');
  canvas.width = 32; canvas.height = 32;
  const context = canvas.getContext('2d', { willReadFrequently: true });
  context.drawImage(video, 0, 0, canvas.width, canvas.height);
  const pixels = context.getImageData(0, 0, canvas.width, canvas.height).data;
  let total = 0;
  for (let i = 0; i < pixels.length; i += 4) total += .2126 * pixels[i] + .7152 * pixels[i + 1] + .0722 * pixels[i + 2];
  return total / (pixels.length / 4);
}

export function assessFace(faces, video) {
  if (faces.length === 0) return { ok: false, message: 'Face not detected' };
  if (faces.length > 1) return { ok: false, message: 'Only one face allowed' };
  const face = faces[0], box = face.detection.box, width = video.videoWidth, height = video.videoHeight;
  if (!width || !height) return { ok: false, message: 'Starting camera...' };
  const size = box.width / width, cx = (box.x + box.width / 2) / width, cy = (box.y + box.height / 2) / height;
  if (box.x < 0 || box.y < 0 || box.x + box.width > width || box.y + box.height > height) return { ok: false, message: 'Keep your entire face visible' };
  if (size < .27) return { ok: false, message: 'Move closer' };
  if (size > .58) return { ok: false, message: 'Move farther' };
  if (Math.abs(cx - .5) > .14 || Math.abs(cy - .5) > .17) return { ok: false, message: 'Center your face' };
  const landmarks = face.landmarks, left = landmarks.getLeftEye(), right = landmarks.getRightEye(), nose = landmarks.getNose(), mouth = landmarks.getMouth();
  if (!left.length || !right.length || !nose.length || !mouth.length) return { ok: false, message: 'Keep eyes, nose and mouth visible' };
  const eyeCenter = (left[0].x + right[3].x) / 2, eyeWidth = Math.abs(right[3].x - left[0].x);
  if (!eyeWidth || Math.abs(nose[3].x - eyeCenter) / eyeWidth > .14) return { ok: false, message: 'Look straight ahead' };
  if (brightness(video) < 55) return { ok: false, message: 'Increase lighting' };
  return { ok: true, message: 'Face Positioned Correctly', face };
}
