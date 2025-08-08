const awnOptions = {
  position: "bottom-right",
    maxNotifications: 4,
    durations: {
      global: 5000
    },
    icons:{
      enabled: true,
      prefix:"<i class='display-5 ri-",
      suffix:"'></i>",
      success:"checkbox-circle-fill",
      alert:"error-warning-fill",
      info:"information-fill",
      warning:"error-warning-fill",
    }
}
const awn = new AWN(awnOptions);

// Close all active collapsible nav links
document.querySelectorAll('a.nav-link.active[data-bs-toggle="collapse"]').forEach((e) => e.click());

const url = new URL(window.location.href);
const params = new URLSearchParams(url.search);

function arraySum(arr) {
  return arr.reduce(function (accumulator, currentValue) {
      return accumulator + currentValue;
  }, 0);
}

function randomString(length) {
  const chars = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
  let result = '';
  for (let i = length; i > 0; --i) result += chars[Math.floor(Math.random() * chars.length)];
  return result;
}

function randomInt(min, max) {
  return Math.floor(Math.random() * (max - min + 1)) + min;
}

function generateUsername(fullName, additional = 'ts') {
  // Remove special characters from the full name
  const cleanedName = fullName.replace(/[^a-zA-Z0-9\s]/g, '');

  // Take the first word
  const firstWord = cleanedName.split(' ')[0];

  // Generate the username by adding "ts" and a random number
  const username = `${firstWord.toLowerCase()}-${additional}-${Math.floor(Math.random() * (999 - 100 + 1)) + 100}`;

  return username;
}

const swalDeleteConfirmation = {
  icon: 'warning',
  showCancelButton: true,
  confirmButtonColor: '#d33',
  cancelButtonColor: '#3085d6',
  confirmButtonText: 'Yes, delete it!',
  cancelButtonText: 'No, cancel!'
};