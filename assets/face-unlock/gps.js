export function getLocation() {
  return new Promise((resolve, reject) => navigator.geolocation.getCurrentPosition(resolve, () => reject(new Error('Location permission is required to mark attendance.')), {
    enableHighAccuracy: true, timeout: 15000, maximumAge: 0
  }));
}
