const dialog = document.createElement('dialog');
dialog.className = 'confirmation-dialog';
dialog.innerHTML = `
    <form method="dialog">
        <p id="dialog-title"></p>
        
        <div class="dialog-actions">
            <button class="button" value="cancel">Cancel</button>
            <button class="button" value="confirm"></button>
        </div>
    </form>
`;

document.body.append(dialog);

const dialogTitle = dialog.querySelector('#dialog-title');
const confirmButton = dialog.querySelector('.button[value="confirm"]');

/* Return true if the user confirmed, or false if they canceled or clicked escape */
export function openConfirmationDialog(dialogTitleText, confirmButtonText) {
    dialogTitle.innerHTML = dialogTitleText;
    confirmButton.textContent = confirmButtonText;
    dialog.returnValue = '';
    dialog.showModal();

    return new Promise(resolve => {
        dialog.addEventListener('close', () => resolve(dialog.returnValue === 'confirm'), { once: true });
    });
}
