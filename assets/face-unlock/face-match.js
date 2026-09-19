export async function getRegisteredDescriptor(base) {
  const response = await fetch(`${base}/api/face-template.php`);
  const data = await response.json();
  if (!data.ok || !Array.isArray(data.descriptor) || data.descriptor.length !== 128) throw new Error(data.error || 'Face not registered.');
  return new Float32Array(data.descriptor);
}

export function matchFace(storedDescriptor, liveDescriptor) {
  if (liveDescriptor.length !== 128) throw new Error('Live face descriptor is invalid.');
  const distance = faceapi.euclideanDistance(storedDescriptor, liveDescriptor);
  const confidence = Math.max(0, (1 - distance) * 100);
  return { distance, confidence, matched: distance <= .45 };
}
