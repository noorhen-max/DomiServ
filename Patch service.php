<!-- ============================================================
     PATCH service.php  —  Remplace les 3 fonctions ci-dessous
     dans la balise <script> existante de service.php
     ============================================================ -->
 
<!-- 1. loadComments  ─────────────────────────────────────────────────── -->
<!-- Remplace l'ancienne fonction loadComments() par celle-ci : -->
 
function loadComments(annonceId) {
    fetch(`get_all_commentaires.php?id=${annonceId}`)
      .then(res => res.json())
      .then(data => {
        const container = document.getElementById(`comments-${annonceId}`);
        if (container) {
            if (data.commentaires && data.commentaires.length > 0) {
                container.innerHTML = data.commentaires
                    .map(comment => renderComment(comment, annonceId)).join('');
            } else {
                container.innerHTML =
                    '<div class="empty-message" style="padding:15px;font-size:13px;">Aucun commentaire pour l\'instant</div>';
            }
        }
 
        // ── Gérer les étoiles selon l'évaluation existante ──────────
        const ratingContainer = document.querySelector(`.rating-stars[data-id="${annonceId}"]`);
        const label = ratingContainer ? ratingContainer.nextElementSibling : null;
        const commentInput = document.querySelector(`#comment-zone-${annonceId} .comment-input`);
 
        if (data.mon_evaluation) {
            const ev = data.mon_evaluation;
 
            if (ev.proprietaire) {
                // L'utilisateur est propriétaire de l'annonce
                if (ratingContainer) {
                    ratingContainer.querySelectorAll('.star').forEach(s => {
                        s.textContent = '☆';
                        s.style.cursor = 'not-allowed';
                        s.style.color  = '#ccc';
                        s.onclick = () => alert('Vous ne pouvez pas évaluer votre propre annonce');
                    });
                }
                if (label) label.textContent = 'Votre annonce';
                if (commentInput) {
                    commentInput.innerHTML =
                        '<p style="color:#94a3b8;font-size:13px;font-style:italic;">Vous ne pouvez pas commenter votre propre annonce.</p>';
                }
            } else {
                // L'utilisateur a déjà évalué
                if (ratingContainer) {
                    ratingContainer.querySelectorAll('.star').forEach((s, i) => {
                        s.textContent  = i < ev.note ? '★' : '☆';
                        s.style.cursor = 'default';
                        if (i < ev.note) s.classList.add('selected');
                        s.onclick = () => alert('Vous avez déjà évalué cette annonce');
                    });
                }
                if (label) label.textContent = `Votre note : ${ev.note}/5 ✓`;
                if (commentInput) {
                    commentInput.innerHTML =
                        '<p style="color:#94a3b8;font-size:13px;font-style:italic;">Vous avez déjà laissé un commentaire sur cette annonce.</p>';
                }
            }
        }
    });
}
 
<!-- ─────────────────────────────────────────────────────────────────── -->
<!-- 2. rateAnnonce  ──────────────────────────────────────────────────  -->
<!-- Remplace l'ancienne fonction rateAnnonce() par celle-ci : -->
 
function rateAnnonce(annonceId, note) {
    <?php if(!isset($_SESSION['user'])): ?>
        alert("Veuillez vous connecter");
        document.getElementById("loginModal").classList.add("show");
        return;
    <?php endif; ?>
 
    const stars = document.querySelectorAll(`.rating-stars[data-id="${annonceId}"] .star`);
    stars.forEach((star, index) => {
        if (index < note) {
            star.classList.add("selected");
            star.textContent = "★";
        } else {
            star.classList.remove("selected");
            star.textContent = "☆";
        }
    });
 
    // Sauvegarder la note sélectionnée pour l'envoi avec le commentaire
    const ratingContainer = document.querySelector(`.rating-stars[data-id="${annonceId}"]`);
    if (ratingContainer) ratingContainer.dataset.selectedNote = note;
 
    const avisLabel = ratingContainer ? ratingContainer.nextElementSibling : null;
    if (avisLabel) avisLabel.textContent = `Note ${note}/5 sélectionnée ✓`;
}
 
<!-- ─────────────────────────────────────────────────────────────────── -->
<!-- 3. addComment  ───────────────────────────────────────────────────  -->
<!-- Remplace l'ancienne fonction addComment() par celle-ci : -->
 
function addComment(annonceId, btn) {
    <?php if(!isset($_SESSION['user'])): ?>
        alert("Veuillez vous connecter");
        document.getElementById("loginModal").classList.add("show");
        return;
    <?php endif; ?>
 
    const commentaire = document.getElementById(`comment-${annonceId}`).value.trim();
    if (!commentaire) {
        alert("Veuillez écrire un commentaire");
        return;
    }
 
    const ratingContainer = document.querySelector(`.rating-stars[data-id="${annonceId}"]`);
    const note = ratingContainer ? (parseInt(ratingContainer.dataset.selectedNote) || 0) : 0;
 
    const originalText = btn.textContent;
    btn.disabled = true;
    btn.textContent = "Envoi...";
 
    fetch("ajouter_commentaire_complet.php", {
        method: "POST",
        headers: {"Content-Type": "application/json"},
        body: JSON.stringify({annonce_id: annonceId, note: note, commentaire: commentaire})
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            document.getElementById(`comment-${annonceId}`).value = "";
            if (ratingContainer) delete ratingContainer.dataset.selectedNote;
            loadComments(annonceId);
            // Mettre à jour le compteur
            const countEl = document.getElementById(`ccount-${annonceId}`);
            if (countEl) {
                const current = parseInt(countEl.textContent) || 0;
                countEl.textContent = current + 1;
            }
        } else {
            alert("Erreur : " + data.message);
        }
        btn.disabled = false;
        btn.textContent = originalText;
    })
    .catch(() => {
        alert("Erreur réseau");
        btn.disabled = false;
        btn.textContent = originalText;
    });
}