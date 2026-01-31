// Telegram-like Profile JavaScript

document.addEventListener('DOMContentLoaded', function() {
    loadProfile();
    setupEventListeners();
});

function setupEventListeners() {
    // Edit button
    document.getElementById('edit-btn').addEventListener('click', toggleEditMode);
    
    // Save button
    document.getElementById('save-btn').addEventListener('click', saveProfile);
    
    // Cancel button
    document.getElementById('cancel-btn').addEventListener('click', cancelEdit);
    
    // Profile picture edit
    document.getElementById('edit-pic-btn').addEventListener('click', function() {
        document.getElementById('pic-input').click();
    });
    
    // Picture input change
    document.getElementById('pic-input').addEventListener('change', handlePicChange);
    
    // Back button
    document.getElementById('back-btn').addEventListener('click', function() {
        window.location.href = 'home.html';
    });
}

function loadProfile() {
    const profile = getProfileData();
    
    // Display profile
    document.getElementById('profile-pic-img').src = profile.avatar || 'https://cdn-icons-png.flaticon.com/512/149/149071.png';
    document.getElementById('edit-profile-pic-img').src = profile.avatar || 'https://cdn-icons-png.flaticon.com/512/149/149071.png';
    document.getElementById('display-name').textContent = profile.name || 'Your Name';
    document.getElementById('display-username').textContent = profile.username ? '@' + profile.username : '';
    document.getElementById('display-bio').textContent = profile.bio || 'No bio yet';
    document.getElementById('display-phone').textContent = profile.phone || '';
    document.getElementById('display-email').textContent = profile.email || '';
    
    // Fill edit form
    document.getElementById('edit-name').value = profile.name || '';
    document.getElementById('edit-username').value = profile.username || '';
    document.getElementById('edit-bio').value = profile.bio || '';
    document.getElementById('edit-phone').value = profile.phone || '';
    document.getElementById('edit-email').value = profile.email || '';
}

function toggleEditMode() {
    const viewMode = document.getElementById('view-mode');
    const editMode = document.getElementById('edit-mode');
    
    viewMode.style.display = 'none';
    editMode.style.display = 'block';
}

function cancelEdit() {
    const viewMode = document.getElementById('view-mode');
    const editMode = document.getElementById('edit-mode');
    
    editMode.style.display = 'none';
    viewMode.style.display = 'block';
    
    // Reset form
    loadProfile();
}

function saveProfile() {
    const name = document.getElementById('edit-name').value.trim();
    const username = document.getElementById('edit-username').value.trim();
    const bio = document.getElementById('edit-bio').value.trim();
    const phone = document.getElementById('edit-phone').value.trim();
    const email = document.getElementById('edit-email').value.trim();
    
    if (!name) {
        alert('Name is required');
        return;
    }
    
    const profile = {
        name: name,
        username: username,
        bio: bio,
        phone: phone,
        email: email,
        avatar: getProfileData().avatar || ''
    };
    
    saveProfileData(profile);
    loadProfile();
    cancelEdit();
}

function handlePicChange(event) {
    const file = event.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const profile = getProfileData();
            profile.avatar = e.target.result;
            saveProfileData(profile);
            document.getElementById('profile-pic-img').src = e.target.result;
            document.getElementById('edit-profile-pic-img').src = e.target.result;
        };
        reader.readAsDataURL(file);
    }
}

function getProfileData() {
    const data = localStorage.getItem('telegram_profile');
    return data ? JSON.parse(data) : {};
}

function saveProfileData(profile) {
    localStorage.setItem('telegram_profile', JSON.stringify(profile));
}