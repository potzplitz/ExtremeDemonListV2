<section class="gdSection gdSection--xxxxl d-flex flex-column gap-3">
    <div class="gdSettings gdSettings__box">
        <h3>General</h3>
        <p>Manage your general settings of the Extreme Demon List</p>
        <div class="separator"></div>
        <div class="gdSettings__content">
            <form class="gdSettings__settings" method="POST" action="<-URL_HTBASE->account/settings">
                <input class="gdInput gdInput--text" name="username" type="text" placeholder="Username" value="<-USERNAME->">
                <input class="gdInput gdInput--text" name="email" type="email" placeholder="E-Mail" value="<-EMAIL->">
                <input class="gdBtn" value="Submit" type="submit">
            </form>
            <div class="gdSettings__pfp">
                <div class="gdPfpUpload" data-pfp-upload data-upload-url="<-URL_HTBASE->account/pfp">
                    <label class="gdPfpUpload__drop" title="Change profile picture">
                        <input class="gdPfpUpload__input" id="pfpInput" type="file" accept="image/png,image/jpeg,image/webp">
                        <img class="gdPfpUpload__img" src="<-PFP_URL->" alt="Profile picture">
                        <span class="gdPfpUpload__overlay">
                            <span class="gdPfpUpload__overlayHint">Change</span>
                            <span class="gdPfpUpload__loading">Uploading…</span>
                        </span>
                        <svg class="gdPfpUpload__progress" viewBox="0 0 100 100" aria-hidden="true">
                            <circle class="gdPfpUpload__progressTrack" cx="50" cy="50" r="47" pathLength="100"></circle>
                            <circle class="gdPfpUpload__progressBar" cx="50" cy="50" r="47" pathLength="100"></circle>
                        </svg>
                    </label>
                    <div class="gdPfpUpload__info">
                        <span class="gdPfpUpload__title">Profile picture</span>
                        <span class="gdPfpUpload__hint">PNG, JPG or WebP · max. 5 MB</span>
                        <label class="gdPfpUpload__btn" for="pfpInput">Choose image</label>
                        <p class="gdPfpUpload__msg" aria-live="polite"></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="gdSettings__box">
        <h3>Main Page</h3>
        <p>Change your settings on the main page</p>
        <div class="separator"></div>
        <div class="gdSettings__content">
            <form class="gdSettings__settings" method="POST" action="<-URL_HTBASE->account/settings" data-order-form>
                <p class="gdSettings__hint">Drag and drop the sections to change their order - you can also use the arrows!</p>

                <ul class="gdOrder" data-order-list>
                    <-MAINPAGE_SECTIONS->
                </ul>

                <input type="hidden" name="mode" value="change_order">
                <input type="hidden" name="order_mainpage" value='<-MAINPAGE_ORDER->' data-order-input>
                <input class="gdBtn" value="Save Order" type="submit">
            </form>
            <form class="gdSettings__settings__mainpage_general d-flex flex-column align-items-start justify-content-between gap-5 h-100 px-lg-4 py-2 pb-0" action="<-URL_HTBASE->account/settings" method="POST">
                <div>
                    <div class="d-flex flex-row gap-2">
                        <input type="checkbox" id="toggle_changelog" name="toggle_changelog" value="<-CHECKED->" <-CHECKED->>
                        <label for="toggle_changelog">Enable Changelog Popup</label>
                    </div>
                </div>
                <input class="gdBtn" value="Save" type="submit">
            </form>
        </div>
    </div>
    <div class="gdSettings__box">
        <h3>Account</h3>
        <p>Change your account details</p>
        <div class="separator"></div>
        <div class="gdSettings__content d-flex flex-md-row flex-column gap-3 w-100" id="gdLink" data-step="<-GD_STEP->">
            <div class="gdSettings__verify w-100 d-flex flex-column gap-2" id="step1">
                <p>Step 1: Request a token and copy paste it in GD [How To]</p>
                <div class="d-flex flex-row gap-1">
                    <input type="text" placeholder="GD Token" autocomplete="off" value="<-GD_TOKEN->" class="gdInput gdInput--text cursor-pointer" readonly disabled>
                    <input type="button" value="Copy" class="gdBtn copy" disabled>
                </div>
                <input type="button" value="Request Token" class="gdBtn request" disabled>
            </div>
            <div class="gdSettings__verify w-100 d-flex flex-column gap-2 h-100" id="step2">
                <p>Step 2: Click "Verify Token" once you've pasted it into GD</p>
                <input type="text" placeholder="Enter GD Username" class="gdInput gdInput--text" disabled>
                <input type="button" value="Verify Token" class="gdBtn" disabled>
            </div>
            <div class="gdSettings__verify w-100 d-flex flex-column gap-2 h-100" id="step3">
                <p>Step 3: Click "Link" to link your GD Account with this Account</p>
                <input type="button" value="Link" class="gdBtn link" disabled>
                <input type="button" value="Unlink" class="gdBtn unlink" disabled>
            </div>
        </div>
    </div>
</section>