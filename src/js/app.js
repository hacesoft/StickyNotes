/* 2026-12-18 / 2.0.44 – Pořadí akcí a čas vytvoření v editoru. o objekt, i celé číslo. */
/* 2026-12-18 / 2.0.43 – V úzkém okně panel nepřekrývá prostor karty. o objekt, b příznak. */
/* 2026-12-18 / 2.0.42 – Vlastník a právo mazání na kartách. o objekt, s text. */
/* 2026-12-17 / 2.0.41 – Nástroje a samostatný export. b příznak, o objekt, a pole, s text, h prvek. */
/* 2026-12-17 / 2.0.40 – Uložení křížkem a počty. h prvek, n číslo, s text, o objekt, a pole, b příznak. */
(() => {
'use strict';
/*
 * 2026-12-16 / 2.0.38 – Šablony, opakování, dávky a přenos JSON.
 * 2026-12-16 / 2.0.37 – Historie vlastníka a globální uchování koše.
 * 2026-12-16 / 2.0.36 – Archiv a koš vlastníka s obnovou.
 * Legenda: a pole, b příznak, h prvek, n číslo, o objekt, s řetězec.
 * 2026-12-16 / 2.0.34: revision-aware atomic save of note + editor formatting; conflict preserves unsaved draft.
 * 2026-12-06 / 2.0.33: restore vertical touch scrolling in the Core-hosted mobile note board; do not capture card swipes.
 * 2026-12-05 / 2.0.32: touch/pen note reordering via dedicated grip, safe scrolling and shared layout persistence.
 * 2026-12-03 / 2.0.31: stable app.js name, loaded with per-app version cache key via Guard.
 * 2026-12-02 / 2.0.29: Localized UI/API errors, translations and unchanged server diagnostic keys.
 * 2026-12-02 / 2.0.24: Admin-only security/visibility tab; use Core 0.20.9 per-app About settings, preserve personal notifications.
 * 2026-12-02 / 2.0.24: Restrict About independently through Sticky Notes app config and Core 0.20.9 policy refresh.
 * 2026-12-01 / 2.0.24: Remove redundant standalone About entry from sidebar;
 * retain the single Core-rendered About tab in application settings.
 * Hungarian notation: o=object/DOM, s=string, a=array, fn=function, b=boolean, n=number, i=integer.
 * 2026-12-01 / 2.0.21: Core About mounted in settings tab like FamilyTree; no duplicate restricted HTML.
 * 2026-12-01 / 2.0.21: Desktop sidebar ear and separate server-side personal preference;
 * native New note button respects sidebar width without nested toolbar clipping.
 * 2026-12-01 / 2.0.20: Keep About entry visible; Core policy controls full vs locked view.
 * 2026-12-01 / 2.0.19: Sidebar category/filter trees and full-width New note action;
 * visual grouping only, data filters and pagination unchanged.
 * 2026-12-01 / 2.0.18: FamilyTree-style icon/name/installed version, new-note button in sidebar,
 * collapsible category tree; no change to stored note data or filter semantics.
 * 2026-11-30 / 2.0.20: desktop scrollable sidebar, mobile/tablet-only drawer, personal page size and card metadata;
 * Core 0.20.9 per-app About policy; Dashboard layout admin-only/global; ntfy per-user unchanged.
 * Hungarian notation: o=object/DOM, s=string, a=array, fn=function, b=boolean.
 */

const $=sId=>document.getElementById(sId);
const oRoot=$('hc-stickynotes-app'); if(!oRoot)return;
const oCore=window.HcSharedAppCore;
const sRequiredCoreVersion=oRoot.dataset.requiredCoreVersion||'';
if(!oCore){console.error('[hc_stickynotes] Shared App Core runtime is unavailable.');return;}
oCore.assertCompatible(sRequiredCoreVersion);
const fnStickyNotesMount=(async()=>{
    const sShellUrl=oRoot.dataset.appShellUrl||'';
    if(!sShellUrl)throw new Error(t('hc_stickynotes','Sticky Notes shell URL is missing.'));
    const oResponse=await fetch(sShellUrl,{credentials:'same-origin',cache:'no-store',headers:{Accept:'text/html'}});
    if(!oResponse.ok)throw new Error(t('hc_stickynotes','Sticky Notes shell failed to load: HTTP %s').replace('%s',String(oResponse.status)));
    const sHtml=await oResponse.text();
    oRoot.innerHTML=sHtml;
    const oAppShell=$('sn-app-shell');
    if(!oAppShell)throw new Error(t('hc_stickynotes','Sticky Notes application layout is missing.'));
    // Installed version comes from Nextcloud's server-rendered Guard metadata.
    const oVersion=$('sn-app-version');
    const sInstalledVersion=String(oRoot.dataset.appVersion||'').trim();
    if(oVersion){oVersion.textContent=sInstalledVersion?'v'+sInstalledVersion:'';oVersion.hidden=!sInstalledVersion;}
    oAppShell.classList.add(oCore.layout.classes.appLayout);
    const oHeader=oAppShell.querySelector('.sn-toolbar');
    if(oHeader)oHeader.classList.add(oCore.layout.classes.header);
    let oStickySidebar=null;
    let bDesktopSidebarExpanded=true;
    let fnSyncSidebarPreference=()=>{};

    const oCategoryTree=$('sn-category-tree');
    const oFilterTree=$('sn-filter-tree');
    const oCategoryFilters=$('sn-category-filters');
    const oFilters=oAppShell.querySelector('.sn-filters');
    if(oCategoryTree&&oFilterTree&&oCategoryFilters&&oFilters){
        const oToolbar=document.createElement('nav');
        oStickySidebar=oToolbar;
        oToolbar.className=oCore.layout.classes.toolbar+' sn-core-toolbar';
        oToolbar.setAttribute('aria-label',t('hc_stickynotes','Sticky Notes controls'));
        const oToolbarInner=document.createElement('div');
        oToolbarInner.className='sn-core-toolbar-inner';
        // Preserve the actual filter DOM and its event handlers inside the collapsible tree.
        oToolbarInner.append(oCategoryTree,oFilterTree,$('sn-tools-tree'));
        oToolbar.append(oToolbarInner);
        oHeader?.insertAdjacentElement('afterend',oToolbar);
        const toggle=document.createElement('button');
        toggle.id='sn-mobile-filters-toggle';toggle.type='button';toggle.textContent='☰';toggle.title=t('hc_stickynotes','Menu');toggle.setAttribute('aria-label',t('hc_stickynotes','Menu'));
        toggle.setAttribute('aria-controls','sn-mobile-filters');toggle.setAttribute('aria-expanded','false');
        oToolbar.id='sn-mobile-filters';
        const menuHeader=document.createElement('div');menuHeader.className='sn-mobile-menu-header';
        const menuLabel=document.createElement('strong');menuLabel.textContent=t('hc_stickynotes','Menu');
        const menuClose=document.createElement('button');menuClose.type='button';menuClose.textContent='×';menuClose.setAttribute('aria-label',t('hc_stickynotes','Close'));
        menuHeader.append(menuLabel,menuClose);oToolbar.prepend(menuHeader);
        const backdrop=document.createElement('button');backdrop.type='button';backdrop.id='sn-mobile-filters-backdrop';backdrop.hidden=true;backdrop.tabIndex=-1;
        backdrop.setAttribute('aria-label',t('hc_stickynotes','Close'));
        oAppShell.append(backdrop);oHeader?.prepend(toggle);
        const setFiltersOpen=bOpen=>{
            const bShouldOpen=!!bOpen&&oAppShell.classList.contains('sn-drawer-mode');
            oToolbar.classList.toggle('is-open',bShouldOpen);
            backdrop.hidden=!bShouldOpen;
            toggle.setAttribute('aria-expanded',String(bShouldOpen));
            oToolbar.setAttribute('aria-hidden',String(!bShouldOpen&&oAppShell.classList.contains('sn-drawer-mode')));
        };
        // Fyzicky dotykove telefony/tablety pouzivaji overlay; desktop dovoluje
        // vlastni volbu zasunuti panelu. Tyto stavy se nikdy navzajem neprepisuji.
        const oTouchQuery=window.matchMedia('(max-width: 600px), (pointer: coarse) and (max-width: 1180px)');
        const fnSyncDrawerMode=()=>{
            const bTouchDrawer=oTouchQuery.matches;
            const bWasDrawer=oAppShell.classList.contains('sn-drawer-mode');
            oAppShell.classList.toggle('sn-drawer-mode',bTouchDrawer);
            // 2.0.33: the Core layout has a bounded viewport. On coarse-pointer
            // phones/tablets its board, not the document or individual cards,
            // owns vertical touch scrolling. The root class scopes the CSS fix.
            oRoot.classList.toggle('sn-touch-scroll-mode',bTouchDrawer);
            oAppShell.classList.toggle('sn-desktop-collapsed',!bTouchDrawer&&!bDesktopSidebarExpanded);
            if(!bTouchDrawer){
                setFiltersOpen(false);
                oToolbar.setAttribute('aria-hidden',String(!bDesktopSidebarExpanded));
                toggle.setAttribute('aria-expanded',String(bDesktopSidebarExpanded));
                toggle.title=t('hc_stickynotes',bDesktopSidebarExpanded?'Close':'Menu');
                toggle.setAttribute('aria-label',toggle.title);
                toggle.textContent=bDesktopSidebarExpanded?'❮':'❯';
            }else{
                if(!bWasDrawer)setFiltersOpen(false);
                toggle.title=t('hc_stickynotes','Menu');
                toggle.setAttribute('aria-label',toggle.title);
                toggle.textContent='☰';
            }
        };
        // Loaded from the authenticated user's Nextcloud settings, not localStorage.
        fnSyncSidebarPreference=bExpanded=>{
            bDesktopSidebarExpanded=bExpanded!==false;
            fnSyncDrawerMode();
        };
        fnSyncDrawerMode();
        const oDrawerResizeObserver=typeof ResizeObserver==='function'?new ResizeObserver(fnSyncDrawerMode):null;
        oDrawerResizeObserver?.observe(oAppShell);
        oTouchQuery.addEventListener?.('change',fnSyncDrawerMode);
        window.addEventListener('resize',fnSyncDrawerMode);
        oAppShell.fnDestroySidebar=()=>{
            oRoot.classList.remove('sn-touch-scroll-mode');
            oDrawerResizeObserver?.disconnect();
            oTouchQuery.removeEventListener?.('change',fnSyncDrawerMode);
            window.removeEventListener('resize',fnSyncDrawerMode);
        };
        toggle.onclick=async()=>{
            if(oAppShell.classList.contains('sn-drawer-mode')){
                setFiltersOpen(!oToolbar.classList.contains('is-open'));
                return;
            }
            // One isolated preference write; never submit the whole settings form or ntfy tokens.
            if(toggle.disabled)return;
            const bPrevious=bDesktopSidebarExpanded;
            const bWanted=!bPrevious;
            bDesktopSidebarExpanded=bWanted;
            fnSyncDrawerMode();
            toggle.disabled=true;
            try{
                const oResponse=await api('/api/settings/sidebar',{
                    method:'PUT',body:JSON.stringify({expanded:bWanted})
                });
                if(typeof oResponse?.sidebarExpanded!=='boolean')throw new Error(t('hc_stickynotes','Sidebar preference not confirmed'));
                settings.sidebarExpanded=oResponse.sidebarExpanded;
                fnSyncSidebarPreference(oResponse.sidebarExpanded);
            }catch(oError){
                fnSyncSidebarPreference(bPrevious);
                console.warn('[hc_stickynotes] Sidebar setting save failed',oError);
                showError(new Error(t('hc_stickynotes','Unable to save sidebar preference.')));
            }finally{toggle.disabled=false;}
        };
        menuClose.onclick=()=>{setFiltersOpen(false);toggle.focus()};
        backdrop.onclick=()=>setFiltersOpen(false);
        oToolbar.addEventListener('click',event=>{if(event.target.closest('#sn-bulk,#sn-import,#sn-export,[data-filter],[data-cat],.sn-sidebar-action,.sn-toolbar-actions button'))setFiltersOpen(false)});
        oToolbar.addEventListener('change',event=>{if(event.target.matches('select'))setFiltersOpen(false)});
        oAppShell.addEventListener('keydown',event=>{
            if(event.key==='Escape'&&oToolbar.classList.contains('is-open')){
                event.preventDefault();setFiltersOpen(false);toggle.focus();
            }
        });
    }
    const oBoard=$('sn-board');
    const oEmpty=$('sn-empty');
    const oPagination=$('sn-pagination');
    if(oBoard&&oEmpty&&oPagination){
        const oContent=document.createElement('div');
        oContent.className=oCore.layout.classes.content;
        const oView=document.createElement('section');
        oView.className=oCore.layout.classes.view;
        const oScroll=document.createElement('div');
        oScroll.className=oCore.layout.classes.scrollArea+' sn-main-scroll';
        const oInner=document.createElement('div');
        oInner.className='sn-page-inner';
        oInner.append($('sn-retention-info'),oBoard,oEmpty,oPagination);
        oScroll.append(oInner);
        oView.append(oScroll);
        oContent.append(oView);
        const oFirstOverlay=oAppShell.querySelector('.sn-overlay');
        const oWorkspace=document.createElement('div');
        oWorkspace.className='sn-workspace';
        if(oFirstOverlay)oAppShell.insertBefore(oWorkspace,oFirstOverlay);
        else oAppShell.append(oWorkspace);
        if(oStickySidebar){
            // Single filter host reused as a left sidebar on desktop and a drawer on mobile.
            // Reparent, do not clone: one Core toolbar and one New-note action across all viewports.
            const oNewNoteHost=$('sn-toolbar-actions');
            if(oNewNoteHost)oStickySidebar.insertBefore(oNewNoteHost,oStickySidebar.querySelector('.sn-core-toolbar-inner'));
            const oSidebarFooter=document.createElement('div');
            oSidebarFooter.className='sn-sidebar-footer';
            const fnCreateSideAction=(sIcon,sLabel,fnOnClick)=>{
                const oButton=document.createElement('button');
                oButton.type='button';oButton.className='sn-sidebar-action';
                oButton.textContent=sIcon+' '+sLabel;
                oButton.title=sLabel;
                oButton.addEventListener('click',fnOnClick);
                return oButton;
            };
            oSidebarFooter.append(
                fnCreateSideAction('🎨',t('hc_stickynotes','Sticky note styles and categories'),()=>openStyleSettings().catch(showError)),
                fnCreateSideAction('⚙',t('hc_stickynotes','Application settings'),()=>openSettings().catch(showError))
            );
            oStickySidebar.append(oSidebarFooter);
            oWorkspace.append(oStickySidebar);
        }
        oWorkspace.append(oContent);
    }
// About belongs to Core. Newer Core versions may expose global admin controls
// through this same mounted component. Do not create a second app-specific policy.
oCore.about.register({id:'hc_stickynotes',name:'Sticky Notes',version:oRoot.dataset.appVersion||'',repository:'https://github.com/hacesoft/StickyNotes',website:'https://hacesoft.cz',publisher:'HaCeSoft',credits:[{role:'testing',name:'Kytka'}],core:'>='+sRequiredCoreVersion});
const fnCoreLog=(sLevel,sMessage,oDetails={})=>{try{oCore.logger?.[sLevel]?.(`[hc_stickynotes] ${sMessage}`,oDetails)}catch(_e){}};

const fnGlobalError=(oEvent)=>{
    try{
        const oElement=document.getElementById('sn-error');
        if(oElement){
            oElement.textContent=t('hc_stickynotes','Sticky Notes')+': '+(oEvent.message||t('hc_stickynotes','Runtime error'));
            oElement.hidden=false;
        }
    }catch(_e){}
};
window.addEventListener('error',fnGlobalError);

const overlays={
 note:$('sn-note-overlay'),
 share:$('sn-share-overlay'),
 settings:$('sn-settings-overlay'),
 style:$('sn-style-overlay')
};
let bNotesSuccessfullyLoaded=false;
let notes=[],categories=[],editorMap={},settings={baseColor:'#fff59d',markerMode:'header',markerSize:7,pinnedNoteIds:[],noteOrder:[],sortMode:'manual',widgetColumns:2,widgetRows:4,canManageWidget:false,pageSize:24,showAssignees:true,showCategories:true,showDueDates:true,layoutWidth:'full',helpMode:false,notifications:{nextcloudEnabled:true,ntfyEnabled:false,ntfyServer:'https://ntfy.sh',ntfyTopic:'',events:{assigned_user:true,assigned_group:true,shared:true,task_completed:true,task_reopened:true,due_24h:true,due_1h:true,due_now:true}},randomTilt:true,noteShadow:true},isAdmin=false,filter='all',categoryFilter=0,sharingNote=null,timer=null,draggedNoteId=null,currentPage=1,assignmentValues=[],sSettingsTab='layout';
const oDefaultVisibility={widget:false,layout:true,notifications:true,notifyNextcloud:true,notifyNtfy:true};
let oCoreVisibilityPolicy=null; // Verified policy of hc_stickynotes only (Core 0.20.9+).
const uid=OC.getCurrentUser().uid;
// Historie názvů patří pouze přihlášenému uživateli; uložené údaje Edge nelze číst.
const sCategoryNameHistoryKey='hc_stickynotes:category-name-history:v1:'+encodeURIComponent(uid);
let aRecentCategoryNames=[];
try{
    const aSavedCategoryNames=JSON.parse(window.localStorage.getItem(sCategoryNameHistoryKey)||'[]');
    if(Array.isArray(aSavedCategoryNames))aRecentCategoryNames=aSavedCategoryNames.filter(v=>typeof v==='string'&&v.trim()).slice(0,15);
}catch(_e){/* Režim bez úložiště zachovává funkčnost editoru. */}


function showError(err,persistent=false){
    const message=err?.message||String(err)||t('hc_stickynotes','Unknown error');
    console.error('[Sticky Notes]',err);
    fnCoreLog('error',message);
    const el=$('sn-error');
    el.textContent=message;
    el.hidden=false;
    clearTimeout(showError._timer);
    if(!persistent){
        try{oCore.notifications.error(message,{dedupeKey:'hc_stickynotes:runtime-error',cooldownMs:1200});}catch(_e){}
        showError._timer=setTimeout(()=>{el.hidden=true},8000);
    }
}
async function confirmAction(message,title=t('hc_stickynotes','Confirm action')){
    return oCore.dialogs.confirm({title,message,confirmLabel:t('hc_stickynotes','Confirm'),cancelLabel:t('hc_stickynotes','Cancel'),danger:true});
}
/**
 * @param {object} oNote Vlastní lísteček z nástěnky.
 * @returns {Promise<void>} Načte metadata historie a otevře dialog s náhledem.
 */
async function openHistory(oNote){
    const sPath=`/api/notes/${oNote.id}/history`;
    const aRows=await api(sPath);
    const hBox=document.createElement('div');
    const hSelect=document.createElement('select');
    const hPreview=document.createElement('div');
    const hRestore=document.createElement('button');
    hSelect.setAttribute('aria-label',t('hc_stickynotes','Version history'));
    hSelect.style.maxWidth='100%';
    hPreview.style.cssText='white-space:pre-wrap;overflow-wrap:anywhere;max-height:40vh;overflow:auto;margin:1em 0';
    hPreview.setAttribute('aria-live','polite');
    hRestore.type='button';
    hRestore.className='primary';
    hRestore.disabled=true;
    hRestore.textContent=t('hc_stickynotes','Restore this version');
    if(aRows.length){
        for(const oRow of aRows){
            hSelect.add(new Option(`#${oRow.revision} · ${dt(Number(oRow.changed_at))} · ${oRow.changed_by}`,String(oRow.revision)));
        }
        hBox.append(hSelect,hPreview,hRestore);
    }else{
        hBox.textContent=t('hc_stickynotes','No previous versions.');
    }
    const oDialog=oCore.dialogs.open({
        title:t('hc_stickynotes','Version history'),
        content:hBox,
        closeLabel:t('hc_stickynotes','Close'),
        actions:[{label:t('hc_stickynotes','Close')}],
    });
    hSelect.onchange=async()=>{
        const sVersion=hSelect.value;
        hRestore.disabled=true;
        hPreview.textContent=t('hc_stickynotes','Loading…');
        try{
            const oData=await api(sPath+'?version='+encodeURIComponent(sVersion));
            if(hSelect.value!==sVersion)return;
            hPreview.textContent=oData.title+'\n\n'+oData.content;
            hPreview.scrollTop=0;
            hRestore.disabled=false;
        }catch(oError){
            if(hSelect.value===sVersion)hPreview.textContent=oError.message;
        }
    };
    hRestore.onclick=async()=>{
        const nVersion=Number(hSelect.value);
        oDialog.close('action');
        try{
            if(!await confirmAction(t('hc_stickynotes','Restore the title, text and formatting?'),hRestore.textContent))return;
            await api(sPath+'/restore',{
                method:'POST',
                body:JSON.stringify({version:nVersion,revision:Number(oNote.revision)}),
            });
            await loadAll();
        }catch(oError){
            showError(oError);
        }
    };
    if(aRows.length)await hSelect.onchange();
}

/**
 * @returns {Promise<string|null>} Otevře dialog pro vložení odkazu.
 */
async function fnPromptLinkUrl(){
    return new Promise((fnResolve)=>{
        let bResolved=false;
        const fnFinish=(sValue)=>{if(bResolved)return;bResolved=true;fnResolve(sValue);};
        const oWrap=document.createElement('div');
        const oLabel=document.createElement('label');
        oLabel.textContent=t('hc_stickynotes','Enter link URL');
        const oInput=document.createElement('input');
        oInput.type='url';
        oInput.value='https://';
        oInput.autocomplete='url';
        oInput.inputMode='url';
        oInput.style.width='100%';
        oLabel.append(oInput);
        oWrap.append(oLabel);
        const oDialog=oCore.dialogs.open({
            title:t('hc_stickynotes','Insert link'),
            content:oWrap,
            size:'small',
            closeLabel:t('hc_stickynotes','Close'),
            actions:[
                {label:t('hc_stickynotes','Cancel'),onClick:()=>fnFinish(null)},
                {label:t('hc_stickynotes','Insert link'),variant:'primary',close:false,onClick:(oController)=>{
                    const sValue=oInput.value.trim();
                    if(!/^https?:\/\//i.test(sValue)){
                        oInput.setCustomValidity(t('hc_stickynotes','Enter link URL'));
                        oInput.reportValidity();
                        oInput.focus();
                        return;
                    }
                    oInput.setCustomValidity('');
                    fnFinish(sValue);
                    oController.close('action');
                }},
            ],
            onClose:()=>fnFinish(null),
        });
        oInput.addEventListener('input',()=>oInput.setCustomValidity(''));
        oInput.addEventListener('keydown',(oEvent)=>{
            if(oEvent.key!=='Enter')return;
            oEvent.preventDefault();
            const sValue=oInput.value.trim();
            if(!/^https?:\/\//i.test(sValue)){oInput.setCustomValidity(t('hc_stickynotes','Enter link URL'));oInput.reportValidity();return;}
            fnFinish(sValue);
            oDialog.close('action');
        });
    });
}
/*
 * API diagnostics remain stable English identifiers for backend clients and logs.
 * Translate only known identifiers for end users; unexpected exceptions stay in
 * the console and receive a safe localized fallback on screen.
 * Hungarian notation: s=string, o=object, b=boolean, n=number, fn=function.
 */
const aLocalizedApiErrors=Object.freeze(["File too large","Invalid selection","Invalid notes file","Invalid recurrence","Admin required", "Administrator required", "Category name is required", "Edit permission required", "Editor content is too large or invalid", "Forbidden", "Invalid About visibility", "Invalid Dashboard dimensions", "Invalid assignee", "Invalid note ID", "Invalid ntfy server URL", "Invalid ntfy token", "Invalid ntfy topic", "Invalid settings visibility keys", "Invalid settings visibility value", "Invalid share permission", "Invalid share type", "Login required", "Not found", "Note content is too large", "Note revision required", "Note changed by another user", "Notification settings are restricted", "Only owner can delete", "Only owner can share", "Only owner can unshare", "Owner permission required", "Too many assignees", "Too many layout items", "Unknown notification event", "Unknown user or group", "ntfy topic is empty", "ntfy with an authorization token requires HTTPS"]);
function fnLocalizeApiError(sMessage,nStatus){
    const sError=String(sMessage||'');
    if(aLocalizedApiErrors.includes(sError))return t('hc_stickynotes',sError);
    const oNtfyStatus=/^ntfy server returned HTTP (\d+)$/.exec(sError);
    if(oNtfyStatus)return t('hc_stickynotes','ntfy server returned HTTP %s').replace('%s',oNtfyStatus[1]);
    console.error('[Sticky Notes API]',nStatus,sError);
    return t('hc_stickynotes','The operation failed. Please try again.');
}
async function api(path,options={}){
    const r=await fetch(OC.generateUrl('/apps/hc_stickynotes'+path),{
        cache:'no-store',
        headers:{requesttoken:OC.requestToken,'Content-Type':'application/json',Accept:'application/json'},
        ...options
    });
    const text=await r.text();
    let data;
    try{data=text?JSON.parse(text):{}}catch(_){data=null}
    // A successful /api/notes response is a JSON array. Both arrays and objects are valid JSON.
    if(data===null || typeof data!=='object'){
        // Nextcloud may return its HTML login/error page after session expiry or a guest access denial.
        // Do not display the entire HTML response to the user as an application error.
        const contentType=r.headers?.get?.('content-type')||'';
        const returnedHtml=/\btext\/html\b/i.test(contentType)||/<(?:!doctype\s+html|html\b|head\b|body\b)/i.test(text.slice(0,1024));
        if(returnedHtml){
            // 2026-12-16 / 2.0.39 – Diagnostika bez obsahu odpovědi a parametrů URL. s text.
            const sRequestId=r.headers.get('X-Request-ID')||'';
            const sTrace=' (HTTP '+r.status+(/^[a-zA-Z0-9_-]{1,100}$/.test(sRequestId)?' · '+sRequestId:'')+')';
            if(r.redirected||[401,403].includes(r.status)||/\/(?:login|logout)(?:\/|[?#]|$)/i.test(r.url||'')){
                throw new Error(t('hc_stickynotes','Your session has expired or access was denied. Sign in again and reload the page.')+sTrace);
            }
            throw new Error(t('hc_stickynotes','Nextcloud returned an HTML page instead of application data. Reload the page and check your access.')+sTrace);
        }
        throw new Error(t('hc_stickynotes','Sticky Notes API returned invalid JSON (HTTP %s).').replace('%s',String(r.status)));
    }
    if(!r.ok){
        const sMessage=typeof data.error==='string'?data.error:(typeof data.message==='string'?data.message:`HTTP ${r.status} ${r.statusText}`);
        const oApiError = new Error(fnLocalizeApiError(sMessage,r.status));
        if (r.status === 409 && data.code === 'NOTE_CONFLICT') {
            oApiError.isNoteConflict = true;
        }
        throw oApiError;
    }
    return data;
}
const esc=s=>String(s??'').replace(/[&<>'"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c]));
const safeLower=value=>String(value??'').toLowerCase();
const dt=t=>t?new Date(t*1000).toLocaleString():'';
const category=id=>categories.find(c=>c.id==id);

function noteTilt(id){const n=Number(id)||0;const raw=((n*37)%9)-4;return raw===0?1:raw;}
function applyLayoutPreferences(){
 oRoot.classList.toggle('sn-layout-centered',settings.layoutWidth==='centered');
 oRoot.classList.toggle('sn-layout-full',settings.layoutWidth!=='centered');
 oRoot.classList.toggle('sn-no-shadow',settings.noteShadow===false);
}

function normalizeHexColor(color){
    if(typeof color!=='string')return '#fff59d';
    let c=color.trim();
    if(/^#[0-9a-f]{3}$/i.test(c)){
        c='#'+c.slice(1).split('').map(x=>x+x).join('');
    }
    return /^#[0-9a-f]{6}$/i.test(c)?c.toLowerCase():'#fff59d';
}
function contrastTextColor(background){
    const c=normalizeHexColor(background).slice(1);
    const rgb=[0,2,4].map(i=>parseInt(c.slice(i,i+2),16)/255).map(v=>v<=0.04045?v/12.92:Math.pow((v+0.055)/1.055,2.4));
    const luminance=0.2126*rgb[0]+0.7152*rgb[1]+0.0722*rgb[2];
    // WCAG contrast: choose between near-black and white.
    const blackContrast=(luminance+0.05)/0.05;
    const whiteContrast=1.05/(luminance+0.05);
    return whiteContrast>blackContrast?'#ffffff':'#171717';
}

function currentEditorData(){return {titleHtml:$('sn-rich-title').innerHTML.trim(),bodyHtml:$('sn-rich-body').innerHTML.trim()};}
function syncPlainFields(){$('sn-title').value=$('sn-rich-title').innerText.trim();$('sn-content').value=$('sn-rich-body').innerText.trim();}
function applyEditorData(n){
    const ed=n?.id?editorMap[String(n.id)]:n?.editor;
    $('sn-rich-title').innerHTML=ed?.titleHtml||esc(n?.title||'');
    $('sn-rich-body').innerHTML=ed?.bodyHtml||esc(n?.content||'').replace(/\n/g,'<br>');
    syncPlainFields();
}
function finalCategoryStyle(){const c=category($('sn-category').value),st=c?.style||{};return {mode:(st.markerMode&&st.markerMode!=='inherit')?st.markerMode:(settings.markerMode||'header'),marker:st.markerColor||c?.color||$('sn-color').value||'#4f86f7',bg:st.background||settings.baseColor||'#fff59d',paper:st.paperType||'plain'};}
function alignPaperSurface(surface,anchor){
    if(!surface||!anchor||surface.classList.contains('sn-paper-plain'))return;
    const cs=getComputedStyle(anchor);
    const fontSize=parseFloat(cs.fontSize)||16;
    let lineHeight=parseFloat(cs.lineHeight);
    if(!Number.isFinite(lineHeight)||lineHeight<=0)lineHeight=fontSize*1.45;

    // Put the paper rule/dot/grid row just under the text baseline, not at the
    // bottom edge of the CSS line box. This keeps subsequent rows visually
    // locked to normal rich-text lines instead of drifting through the text.
    const baseline=Math.min(lineHeight-3,((lineHeight-fontSize)/2)+(fontSize*.86)+2);
    const origin=(anchor.offsetTop||0)+baseline-lineHeight;
    surface.style.setProperty('--sn-paper-step',`${lineHeight}px`);
    surface.style.setProperty('--sn-paper-origin-y',`${origin}px`);
}
function alignEditorPaper(){alignPaperSurface($('sn-note-paper'),$('sn-rich-body'));}
function alignRenderedPapers(){
    document.querySelectorAll('#hc-hc-stickynotes-app .sn-card:not(.sn-paper-plain)').forEach(card=>alignPaperSurface(card,card.querySelector('.sn-content')));
}
function applyEditorAppearance(){
    const st=finalCategoryStyle(),p=$('sn-note-paper');
    const effectiveBg=st.mode==='full'?st.marker:st.bg;
    const text=contrastTextColor(effectiveBg);
    p.className='sn-note-paper sn-live-'+st.mode+' sn-paper-'+st.paper;
    p.style.setProperty('--sn-live-marker',st.marker);
    p.style.setProperty('--sn-paper-text',text);
    p.style.backgroundColor=effectiveBg;
    $('sn-rich-title').style.color=text;
    $('sn-rich-body').style.color=text;
    const sep=text==='#ffffff'?'rgba(255,255,255,.38)':'rgba(0,0,0,.28)';
    p.style.setProperty('--sn-separator',sep);
    requestAnimationFrame(alignEditorPaper);
}

const pinnedIds=()=>new Set((settings.pinnedNoteIds||[]).map(Number));
function orderedNotes(input){
    const pins=pinnedIds();
    const mode=settings.sortMode||'manual';
    const order=(settings.noteOrder||[]).map(Number);
    const pos=new Map(order.map((id,i)=>[id,i]));
    return [...input].sort((a,b)=>{
        const ap=pins.has(Number(a.id)),bp=pins.has(Number(b.id));
        if(ap!==bp)return ap?-1:1;
        if(mode==='category'){
            const ac=(category(a.categoryId)?.name||'').toLocaleLowerCase();
            const bc=(category(b.categoryId)?.name||'').toLocaleLowerCase();
            const cmp=ac.localeCompare(bc,undefined,{sensitivity:'base'});
            if(cmp!==0)return cmp;
        }else if(mode==='newest'){
            return (b.createdAt||0)-(a.createdAt||0);
        }else if(mode==='oldest'){
            return (a.createdAt||0)-(b.createdAt||0);
        }else{
            const ai=pos.has(Number(a.id))?pos.get(Number(a.id)):Number.MAX_SAFE_INTEGER;
            const bi=pos.has(Number(b.id))?pos.get(Number(b.id)):Number.MAX_SAFE_INTEGER;
            if(ai!==bi)return ai-bi;
        }
        return (b.updatedAt||0)-(a.updatedAt||0);
    });
}
function renderStats(){
    $('sn-stat-total').textContent=notes.length;
    $('sn-stat-active').textContent=notes.filter(n=>!n.completedAt).length;
    $('sn-stat-done').textContent=notes.filter(n=>!!n.completedAt).length;
}
async function saveLayout(){
    settings=await api('/api/layout',{method:'PUT',body:JSON.stringify({
        pinnedNoteIds:(settings.pinnedNoteIds||[]).map(Number),
        noteOrder:(settings.noteOrder||[]).map(Number)
    })});
}
function assigneeLabel(value){
    if(!value)return '';
    return value.startsWith('group:')?'👥 '+value.slice(6):'👤 '+value;
}


const focusableSelector='button:not([disabled]),[href],input:not([disabled]),select:not([disabled]),textarea:not([disabled]),[contenteditable="true"],[tabindex]:not([tabindex="-1"])';
let activeOverlayName=null;
let overlayReturnFocus=null;

function visibleFocusable(container){
    return [...container.querySelectorAll(focusableSelector)].filter(el=>!el.hidden&&el.getAttribute('aria-hidden')!=='true'&&el.offsetParent!==null);
}
function closeAll({restoreFocus=true}={}){
    const returnTo=overlayReturnFocus;
    Object.values(overlays).forEach(o=>{if(o){o.hidden=true;o.setAttribute('aria-hidden','true')}});
    activeOverlayName=null;
    overlayReturnFocus=null;
    hideAssigneeResults();
    hideCategoryIconPicker();
    closeCategoryEditor();
    if(restoreFocus&&returnTo?.isConnected){requestAnimationFrame(()=>returnTo.focus?.());}
}
function openOverlay(name){
    if(activeOverlayName)closeAll({restoreFocus:false});
    const o=overlays[name];
    if(!o)return;
    overlayReturnFocus=document.activeElement instanceof HTMLElement?document.activeElement:null;
    activeOverlayName=name;
    o.hidden=false;o.setAttribute('aria-hidden','false');
    syncVisualViewport();
    requestAnimationFrame(()=>{
        const modal=o.querySelector('[role="dialog"]')||o.querySelector('.sn-modal')||o;
        const target=visibleFocusable(modal)[0]||modal;
        if(target===modal&&!modal.hasAttribute('tabindex'))modal.setAttribute('tabindex','-1');
        target.focus?.({preventScroll:true});
    });
}
function wireOverlayClose(name,...ids){
    ids.forEach(id=>{const b=$(id);if(b)b.onclick=()=>closeAll()});
    const o=overlays[name];
    if(o)o.addEventListener('click',e=>{if(e.target===o)closeAll()});
}
wireOverlayClose('note','sn-note-x','sn-note-cancel');
wireOverlayClose('share','sn-share-x','sn-share-close');
$('sn-settings-x').onclick=closeSettings;
wireOverlayClose('style','sn-style-x','sn-style-close');

let oStickyAboutController=null;
/** @brief True only when a tab is visible according to server policy; admin controls are separate. */
function fnCanSeeSettingsTab(sTab){
    const bAdmin=settings.canManageSecurity===true;
    if(sTab==='security')return bAdmin;
    if(sTab==='about')return true; // Core renders a locked, limited card for ordinary users.
    if(bAdmin)return true;
    const oVisibility={...oDefaultVisibility,...(settings.securityVisibility||{})};
    if(sTab==='widget')return oVisibility.widget;
    if(sTab==='layout')return oVisibility.layout;
    if(sTab==='notifications')return oVisibility.notifications&&(oVisibility.notifyNextcloud||oVisibility.notifyNtfy);
    return false;
}
/** @brief Hide restricted tab entries and notification sections; never erase saved preferences. */
function fnApplySettingsVisibility(){
    const bAdmin=settings.canManageSecurity===true;
    const oVisibility={...oDefaultVisibility,...(settings.securityVisibility||{})};
    document.querySelectorAll('#sn-settings-overlay [data-sn-settings-tab]').forEach((oTab)=>{
        oTab.hidden=!fnCanSeeSettingsTab(oTab.dataset.snSettingsTab);
    });
    const bNextcloud=bAdmin||(oVisibility.notifications&&oVisibility.notifyNextcloud);
    const bNtfy=bAdmin||(oVisibility.notifications&&oVisibility.notifyNtfy);
    document.querySelectorAll('#sn-settings-overlay .sn-nextcloud-visibility').forEach(oItem=>{oItem.hidden=!bNextcloud;});
    document.querySelectorAll('#sn-settings-overlay .sn-ntfy-visibility').forEach(oItem=>{oItem.hidden=!bNtfy;});
    const oEvents=$('sn-settings-overlay')?.querySelector('.sn-notification-events-card');
    if(oEvents)oEvents.hidden=!(bNextcloud||bNtfy);
    // Ordinary users can see an administrator-enabled widget tab, but never edit global dimensions.
    $('sn-widget-columns').disabled=!bAdmin;
    $('sn-widget-rows').disabled=!bAdmin;
    if(!fnCanSeeSettingsTab(sSettingsTab))selectSettingsTab('layout');
}
/** @brief Select an authorized tab; About is rendered by Core, never local HTML. */
function selectSettingsTab(sTab='layout'){
    if(!fnCanSeeSettingsTab(sTab)){
        sTab=['layout','notifications','widget','about'].find(fnCanSeeSettingsTab)||'about';
    }
    sSettingsTab=sTab;
    if(sTab==='about'){
        const oHost=$('sn-core-about');
        if(oHost){
            try{
                oStickyAboutController?.destroy?.();
                oHost.replaceChildren();
                oStickyAboutController=oCore.about.mount(oHost,{app:{id:'hc_stickynotes'},heading:false});
            }catch(oError){showError(oError);}
        }
    }

    document.querySelectorAll('#sn-settings-overlay [data-sn-settings-tab]').forEach((oButton)=>{
        const bActive=(oButton.dataset.snSettingsTab===sTab);
        oButton.classList.toggle('active',bActive);
        oButton.setAttribute('aria-selected',bActive?'true':'false');
        oButton.tabIndex=bActive?0:-1;
    });
    document.querySelectorAll('#sn-settings-overlay [data-sn-settings-panel]').forEach((oPanel)=>{
        const bActive=(oPanel.dataset.snSettingsPanel===sTab);
        oPanel.hidden=!bActive;
        oPanel.classList.toggle('active',bActive);
    });
}
/** @brief Read only THIS application's About policy through Core 0.20.9 public API.
 * @return {Promise<{about:string}>} Own policy; missing value defaults to all.
 */
async function fnReadCoreAboutPolicy(){
    const oPolicy=await oCore.about.getPolicy('hc_stickynotes');
    const sAbout=oPolicy?.visibility?.about??'all';
    if(!['all','admin'].includes(sAbout)){
        throw new Error(t('hc_stickynotes','Cannot verify Shared App Core visibility settings.'));
    }
    return {about:sAbout};
}
/** @brief Render the privileged checkbox panel with the effective Core value. */
function fnRenderSecurity(){
    if(settings.canManageSecurity!==true)return;
    $('sn-trash-days').value=String(settings.trashDays||0);
    $('sn-trash-status').textContent='';
    const oVisibility={...oDefaultVisibility,...(settings.securityVisibility||{})};
    const aFields={widget:'sn-security-widget',layout:'sn-security-layout',notifications:'sn-security-notifications',notifyNextcloud:'sn-security-nextcloud',notifyNtfy:'sn-security-ntfy'};
    for(const [sKey,sId] of Object.entries(aFields))$(sId).checked=oVisibility[sKey];
    const bParent=$('sn-security-notifications').checked;
    $('sn-security-nextcloud').disabled=!bParent;
    $('sn-security-ntfy').disabled=!bParent;
    const oAbout=$('sn-security-about');
    oAbout.checked=oCoreVisibilityPolicy?.about==='admin';
    oAbout.disabled=!oCoreVisibilityPolicy;
    $('sn-security-status').textContent=oCoreVisibilityPolicy?'':t('hc_stickynotes','Cannot verify Shared App Core visibility settings.');
}
/** @brief Save only Sticky Notes' app-scoped policy through its protected endpoint.
 * @return {Promise<void>} The Core policy cache is refreshed after the server commits.
 */
async function fnSaveSecurity(){
    if(settings.canManageSecurity!==true)throw new Error(t('hc_stickynotes','Administrator required'));
    const oButton=$('sn-settings-x');
    const oStatus=$('sn-security-status');
    if(!oCoreVisibilityPolicy)throw new Error(t('hc_stickynotes','Cannot verify Shared App Core visibility settings.'));
    oButton.disabled=true;
    try{
        const oVisibility={
            widget:$('sn-security-widget').checked,
            layout:$('sn-security-layout').checked,
            notifications:$('sn-security-notifications').checked,
            notifyNextcloud:$('sn-security-nextcloud').checked,
            notifyNtfy:$('sn-security-ntfy').checked
        };
        // Checked means ADMIN RESTRICTION, not global full visibility.
        const sWantedAbout=$('sn-security-about').checked?'admin':'all';
        const oSaved=await api('/api/settings/visibility',{
            method:'PUT',body:JSON.stringify({visibility:oVisibility,aboutVisibility:sWantedAbout})
        });
        settings.securityVisibility=oSaved.securityVisibility;
        settings.aboutVisibility=oSaved.aboutVisibility;
        oCoreVisibilityPolicy={about:oSaved.aboutVisibility};
        // Core must immediately re-read hc_stickynotes/core_about_visibility.
        // No other application's policy is touched.
        let bPolicyRefreshed=false;
        try{
            await oCore.about.refreshPolicy('hc_stickynotes');
            oCoreVisibilityPolicy=await fnReadCoreAboutPolicy();
            bPolicyRefreshed=true;
        }catch(oRefreshError){
            console.warn('[Sticky Notes] About saved; policy refresh will take effect on reload:',oRefreshError);
        }
        fnApplySettingsVisibility();

        oStatus.textContent=bPolicyRefreshed
            ? t('hc_stickynotes','Visibility settings saved.')
            : t('hc_stickynotes','About setting saved. Reload the page to refresh the card.');
        try{oCore.notifications.success(oStatus.textContent);}catch(_oError){}
    }catch(oError){
        oStatus.textContent=oError?.message||String(oError);
        throw oError;
    }finally{oButton.disabled=bSavingSettings;}
}
function bindSettingsTabs(){
    document.querySelectorAll('#sn-settings-overlay [data-sn-settings-tab]').forEach((oButton)=>{
        oButton.addEventListener('click',()=>selectSettingsTab(oButton.dataset.snSettingsTab||'widget'));
        oButton.addEventListener('keydown',(oEvent)=>{
            const aButtons=[...document.querySelectorAll('#sn-settings-overlay [data-sn-settings-tab]')].filter(oItem=>!oItem.hidden);
            const iIndex=aButtons.indexOf(oButton);
            if(iIndex<0)return;
            if(oEvent.key!=='ArrowRight'&&oEvent.key!=='ArrowLeft'&&oEvent.key!=='Home'&&oEvent.key!=='End')return;
            oEvent.preventDefault();
            let iTarget=iIndex;
            if(oEvent.key==='ArrowRight')iTarget=(iIndex+1)%aButtons.length;
            else if(oEvent.key==='ArrowLeft')iTarget=(iIndex-1+aButtons.length)%aButtons.length;
            else if(oEvent.key==='Home')iTarget=0;
            else if(oEvent.key==='End')iTarget=aButtons.length-1;
            aButtons[iTarget]?.focus();
            selectSettingsTab(aButtons[iTarget]?.dataset.snSettingsTab||'widget');
        });
    });
}
function resetMovableDialog(oDialog){
    if(!oDialog)return;
    oDialog.dataset.dragDx='0';
    oDialog.dataset.dragDy='0';
    oDialog.style.setProperty('--sn-dx','0px');
    oDialog.style.setProperty('--sn-dy','0px');
}
function initMovableDialog(sOverlayId,sHandleSelector){
    const oOverlay=$(sOverlayId);
    const oDialog=oOverlay?.querySelector('[role="dialog"]')||oOverlay?.querySelector('.sn-modal');
    const oHandle=oDialog?.querySelector(sHandleSelector);
    if(!oOverlay||!oDialog||!oHandle||oDialog.dataset.movableInit==='1')return;
    oDialog.dataset.movableInit='1';
    resetMovableDialog(oDialog);
    let oDrag=null;
    const fnCanStart=(oTarget)=>!oTarget.closest('button,input,select,textarea,label,a');
    const fnMove=(oEvent)=>{
        if(!oDrag)return;
        const iDx=oDrag.startDx+(oEvent.clientX-oDrag.startX);
        const iDy=oDrag.startDy+(oEvent.clientY-oDrag.startY);
        oDialog.dataset.dragDx=String(iDx);
        oDialog.dataset.dragDy=String(iDy);
        oDialog.style.setProperty('--sn-dx',iDx+'px');
        oDialog.style.setProperty('--sn-dy',iDy+'px');
    };
    const fnStop=()=>{if(!oDrag)return;oDrag=null;oDialog.classList.remove('sn-is-dragging');};
    oHandle.addEventListener('pointerdown',(oEvent)=>{
        if((oEvent.button??0)!==0||!fnCanStart(oEvent.target))return;
        oDrag={startX:oEvent.clientX,startY:oEvent.clientY,startDx:parseFloat(oDialog.dataset.dragDx||'0')||0,startDy:parseFloat(oDialog.dataset.dragDy||'0')||0};
        oDialog.classList.add('sn-is-dragging');
        oHandle.setPointerCapture?.(oEvent.pointerId);
        oEvent.preventDefault();
    });
    oHandle.addEventListener('pointermove',fnMove);
    oHandle.addEventListener('pointerup',fnStop);
    oHandle.addEventListener('pointercancel',fnStop);
    oHandle.addEventListener('dblclick',(oEvent)=>{if(fnCanStart(oEvent.target))resetMovableDialog(oDialog);});
}
bindSettingsTabs();
initMovableDialog('sn-settings-overlay','.sn-settings-drag-handle');

const fnDocumentKeydown=(e)=>{
    if(!activeOverlayName)return;
    const o=overlays[activeOverlayName];
    if(!o||o.hidden)return;
    if(activeOverlayName==='settings'&&(bSavingSettings||e.key==='Escape'))return;
    if(e.key==='Escape'){e.preventDefault();if(!$('sn-icon-picker')?.hidden){hideCategoryIconPicker();$('sn-icon-current')?.focus();return;}closeAll();return;}
    if(e.key!=='Tab')return;
    const modal=o.querySelector('[role="dialog"]')||o.querySelector('.sn-modal')||o;
    const items=visibleFocusable(modal);
    if(!items.length){e.preventDefault();modal.focus?.();return;}
    const first=items[0],last=items[items.length-1];
    if(e.shiftKey&&document.activeElement===first){e.preventDefault();last.focus();}
    else if(!e.shiftKey&&document.activeElement===last){e.preventDefault();first.focus();}
};
document.addEventListener('keydown',fnDocumentKeydown);

function visualViewportBox(){
    const vv=window.visualViewport;
    return vv?{left:vv.offsetLeft,top:vv.offsetTop,width:vv.width,height:vv.height}:{left:0,top:0,width:window.innerWidth,height:window.innerHeight};
}
function syncVisualViewport(){
    const vp=visualViewportBox();
    oRoot.style.setProperty('--sn-vv-height',`${Math.max(1,Math.round(vp.height))}px`);
    oRoot.style.setProperty('--sn-vv-top',`${Math.round(vp.top)}px`);
    oRoot.style.setProperty('--sn-vv-left',`${Math.round(vp.left)}px`);
}

let aStored=[];
let nFolderRequest=0;

/** @returns {boolean} Zda je aktuální pohled vyhrazen vlastníkovi. */
function isStoredView(){
    return filter==='archive'||filter==='trash'||filter==='templates';
}

/** @returns {Array} Lístečky aktuálního pohledu bez změny dat. */
function viewNotes(){
    return isStoredView()?aStored:notes;
}

/**
 * Načte jen vybranou složku a zahodí opožděné odpovědi.
 * @returns {Promise<void>} Změní seznam a překreslí karty nebo zobrazí chybu.
 */
async function refreshFolder(){
    const nRequest=++nFolderRequest;
    aStored=[];
    render();
    if(!isStoredView())return;
    $('sn-empty').textContent=t('hc_stickynotes','Loading…');
    try{
        const aRows=await api('/api/stored?folder='+filter);
        if(nRequest!==nFolderRequest)return;
        if(!Array.isArray(aRows))throw new Error(t('hc_stickynotes','Unexpected response: expected a JSON array'));
        aStored=aRows;
        render();
    }catch(oError){
        if(nRequest===nFolderRequest){
            $('sn-empty').textContent=t('hc_stickynotes','Unable to load Sticky Notes');
            showError(oError);
        }
    }
}

/**
 * @param {string} sAction Operace přesunu.
 * @param {string} sLabel Lokalizovaný popis.
 * @param {string} sIcon Symbol akce.
 * @returns {string} HTML tlačítka se čtečkovým popisem, bez změny DOM.
 */
function moveButton(sAction,sLabel,sIcon){
    return `<button type="button" data-move="${sAction}" title="${esc(sLabel)}" aria-label="${esc(sLabel)}">${sIcon}</button>`;
}

/**
 * @param {object} oNote Lísteček vlastníka.
 * @returns {string} Povolené akce podle umístění, bez zápisu.
 */
function storedActions(oNote){
    if(Number(oNote.storageState)===4){
        return `<button type="button" data-act="use-template" title="${esc(t('hc_stickynotes','Use template'))}">＋</button>`+
            moveButton('trashTemplate',t('hc_stickynotes','Move to trash'),'🗑');
    }
    if(Number(oNote.storageState)===5)return moveButton('restoreTemplate',t('hc_stickynotes','Templates'),'↩');
    if(Number(oNote.storageState)===1){
        return moveButton('unarchive',t('hc_stickynotes','Unarchive'),'↩')+
            moveButton('trashArchived',t('hc_stickynotes','Move to trash'),'🗑');
    }
    return Number(oNote.storageState)===3
        ?moveButton('restoreArchived',t('hc_stickynotes','Restore to archive'),'↩ 📦')
        :moveButton('restore',t('hc_stickynotes','Restore'),'↩');
}

/**
 * @param {object} n Lísteček aktuálního pohledu.
 * @returns {boolean} Shoda s filtry, bez zápisu.
 */
function visible(n){
    if(!matchesView(n,filter))return false;
    const q=safeLower($('sn-search')?.value);
    if(q&&!(`${n.title} ${n.content}`).toLowerCase().includes(q))return false;
    if(categoryFilter&&n.categoryId!=categoryFilter)return false;
    return true;
}

let oFolderCounts=null;

// ------------------------------------------------------------------------
/** @returns {Promise<void>} Načte pouze počty vlastníka, pokud je uživatel zapnul. */
async function readCounts(){
    oFolderCounts=null;
    if(settings.showCounts!==true)return;
    try{
        oFolderCounts=await api('/api/counts');
    }catch(oError){
        showError(oError);
    }
}

// ------------------------------------------------------------------------
/**
 * @param {object} oNote Dostupná karta.
 * @param {string} sView Filtr.
 * @returns {boolean} Shoda s filtrem před hledáním a výběrem kategorie.
 */
function matchesView(oNote,sView){
    if(['archive','trash','templates'].includes(sView))return true;
    if(sView==='done')return !!oNote.completedAt;
    if(oNote.completedAt)return false;
    if(sView==='mine')return oNote.ownerUid===uid;
    if(sView==='assigned')return !!oNote.assignedToMe;
    if(sView==='shared')return oNote.ownerUid!==uid&&!oNote.assignedToMe;
    return true;
}

// ------------------------------------------------------------------------
/** @returns {void} Doplní počty před vyhledáváním a stránkováním v aktuálním pohledu. */
function renderCounts(){
    for(const hOld of document.querySelectorAll('.sn-menu-count'))hOld.remove();
    const aFilters=document.querySelectorAll('.sn-filters [data-filter]');
    for(const hButton of aFilters)hButton.classList.toggle('sn-counted',settings.showCounts===true);
    if(settings.showCounts!==true)return;
    const oCategories=new Map([[0,0]]);
    for(const oNote of viewNotes()){
        if(!matchesView(oNote,filter))continue;
        oCategories.set(0,oCategories.get(0)+1);
        const nId=Number(oNote.categoryId);
        if(nId)oCategories.set(nId,(oCategories.get(nId)||0)+1);
    }
    for(const hButton of [...aFilters,...document.querySelectorAll('#sn-category-filters [data-cat]')]){
        const sView=hButton.dataset.filter;
        let nCount;
        if(!sView)nCount=oCategories.get(Number(hButton.dataset.cat))||0;
        else if(['archive','trash','templates'].includes(sView)){
            nCount=oFolderCounts?(oFolderCounts[sView]?.[categoryFilter]||0):'–';
        }else{
            nCount=notes.filter(oNote=>matchesView(oNote,sView)&&
                (sView==='all'||!categoryFilter||oNote.categoryId==categoryFilter)).length;
        }
        const hCount=document.createElement('small');
        hCount.className='sn-menu-count';
        hCount.textContent=String(nCount);
        hButton.append(hCount);
    }
}

/** Build category buttons with a full-name tooltip; CSS ellipsis is only visual. */
function renderCategoryFilters(){
    $('sn-category-filters').innerHTML=`<button type="button" data-cat="0" class="${!categoryFilter?'active':''}">${t('hc_stickynotes','All categories')}</button>`+
    categories.map(c=>`<button type="button" data-cat="${c.id}" title="${esc(c.name)}" class="${categoryFilter==c.id?'active':''}"><i style="background:${esc(c.color)}"></i><span class="sn-category-label">${esc(c.icon)} ${esc(c.name)}${c.isSystem?' 🔒':''}</span></button>`).join('');
}
// ------------------------------------------------------------------------
/**
 * @param {object} oNote Lísteček z autorizovaného seznamu.
 * @returns {string} Bezpečný popis vlastníka cizího lístečku pro lištu. Bez zápisu.
 */
function ownerButton(oNote){
    if(oNote.ownerUid===uid)return '';
    const sOwner=t('hc_stickynotes','Owner')+' · '+oNote.ownerUid;
    const sHint=sOwner+' — '+t('hc_stickynotes','Only owner can delete');
    return `<button type="button" class="sn-owner-info" data-act="owner" title="${esc(sHint)}" aria-label="${esc(sHint)}"><span>${esc(sOwner)}</span></button>`;
}

/** @returns {void} Překreslí filtry, počítadla, karty a stránkování v DOM. */
function render(){
    renderCategoryFilters();
    renderCounts();
    renderStats();
    applyLayoutPreferences();

    const filtered=orderedNotes(viewNotes().filter(visible));
    const bHasOwn=filtered.some(oNote=>oNote.ownerUid===uid);
    $('sn-bulk').disabled=!bHasOwn;
    $('sn-export').disabled=!bHasOwn||filter==='trash';
    $('sn-export').title=t('hc_stickynotes','Own notes in this view, except trash');
    const nPageSize=Number(settings.pageSize); // 0 = explicit no pagination; filter 'all' remains independent.
    const pageSize=nPageSize>0?nPageSize:Math.max(filtered.length,1);
    const totalPages=Math.max(1,Math.ceil(filtered.length/pageSize));
    if(currentPage>totalPages)currentPage=totalPages;
    if(currentPage<1)currentPage=1;
    const start=(currentPage-1)*pageSize;
    const list=filtered.slice(start,start+pageSize);

    $('sn-empty').textContent=t('hc_stickynotes','No sticky notes yet.');
    if(filter==='trash'&&settings.trashDays){
        $('sn-retention-info').textContent=t('hc_stickynotes','Retention in days (all users)')+' · '+settings.trashDays;
    }
    $('sn-retention-info').hidden=filter!=='trash'||!settings.trashDays;
    $('sn-empty').hidden=!!filtered.length;
    $('sn-board').innerHTML=list.map(n=>{
        const c=category(n.categoryId);
        const st=c?.style||{};
        const mode=(st.markerMode&&st.markerMode!=='inherit')?st.markerMode:(settings.markerMode||'header');
        const mark=st.markerColor||c?.color||n.color||'#4f86f7';
        const base=st.background||settings.baseColor||'#fff59d';
        const paper=st.paperType||'plain';
        const effectiveBase=mode==='full'?mark:base;
        const textColor=contrastTextColor(effectiveBase);
        return `<article class="sn-card sn-marker-${esc(mode)} sn-paper-${esc(paper)} ${n.completedAt?'sn-done':''}" style="--sn-base:${esc(base)};--sn-marker:${esc(mark)};--sn-text:${textColor};--sn-marker-size:${Number(settings.markerSize)||7}px;--sn-tilt:${settings.randomTilt===false?0:noteTilt(n.id)}deg" data-id="${n.id}" draggable="${!isStoredView()&&settings.sortMode==='manual'}">
        ${settings.showCategories!==false&&c?`<div class="${mode==='header'?'sn-category-head':'sn-category-badge'}" style="--sn-category:${esc(c.color)}"><span>${esc(c.icon||"📝")}</span><strong>${esc(c.name)}</strong></div>`:''}
        <div class="sn-card-head"><strong>${(n.editor||editorMap[String(n.id)])?.titleHtml||esc(n.title||t('hc_stickynotes','Untitled note'))}</strong>${n.priority==='important'?'<span>❗</span>':''}${!isStoredView()&&settings.sortMode==='manual'?`<button class="sn-touch-reorder-handle" type="button" title="${esc(t('hc_stickynotes','Drag to reorder'))}" aria-label="${esc(t('hc_stickynotes','Drag to reorder'))}" draggable="false">⠿</button>`:''}</div>
        <div class="sn-content">${(n.editor||editorMap[String(n.id)])?.bodyHtml||esc(n.content).replace(/\n/g,'<br>')}</div>
        <div class="sn-card-footer"><div class="sn-card-info">${settings.showAssignees!==false&&(n.assignedUids||[n.assignedUid].filter(Boolean)).length?`<span class="sn-assignee-badge" title="${t('hc_stickynotes','Assigned to')}">👤 ${esc((n.assignedUids||[n.assignedUid]).filter(Boolean).join(', '))}</span>`:''}${settings.showDueDates!==false&&n.dueAt?`<span class="sn-due-badge" title="${t('hc_stickynotes','Due date')}">⏰ ${esc(dt(n.dueAt))}</span>`:''}</div><div class="sn-actions">${isStoredView()?ownerButton(n)+storedActions(n):`${n.canEdit?`<button type="button" data-act="edit" title="${t('hc_stickynotes','Edit')}">✎</button>`:''}${n.ownerUid===uid?`<button type="button" data-act="share" title="${t('hc_stickynotes','Share')}">↗</button>`:''}<button type="button" data-act="pin" title="${pinnedIds().has(Number(n.id))?t('hc_stickynotes','Unpin'):t('hc_stickynotes','Pin')}">${pinnedIds().has(Number(n.id))?'📌':'📍'}</button>${n.canEdit?`<button type="button" data-act="complete" title="${n.completedAt?t('hc_stickynotes','Restore'):t('hc_stickynotes','Mark as done')}">${n.completedAt?'↩':n.repeatRule?'🔁':'✓'}</button>`:''}${ownerButton(n)}${n.ownerUid===uid?
            `<button type="button" data-act="copy" aria-label="${esc(t('hc_stickynotes','Duplicate'))}" title="${esc(t('hc_stickynotes','Duplicate'))}">⧉</button>`+
            `<button type="button" data-act="history"  title="${esc(t('hc_stickynotes','Version history'))}" aria-label="${esc(t('hc_stickynotes','Version history'))}">🕘</button>`+
            moveButton('archive',t('hc_stickynotes','Archive note'),'📦')+
            moveButton('trash',t('hc_stickynotes','Move to trash'),'🗑'):''}`}</div></div></article>`;
    }).join('');

    const pager=$('sn-pagination');
    pager.hidden=nPageSize===0||filtered.length<=pageSize;
    $('sn-page-info').textContent=`${currentPage} / ${totalPages}`;
    $('sn-page-first').disabled=currentPage<=1;
    $('sn-page-prev').disabled=currentPage<=1;
    $('sn-page-next').disabled=currentPage>=totalPages;
    $('sn-page-last').disabled=currentPage>=totalPages;
    requestAnimationFrame(alignRenderedPapers);
}
async function loadAll(){
    const results=await Promise.allSettled([
        api('/api/notes'),
        api('/api/categories'),
        api('/api/settings'),
        api('/api/editor')
    ]);

    const failures=[];

    // Never interpret an API or response-format error as an empty notes collection.
    if(results[0].status==='fulfilled' && Array.isArray(results[0].value)){
        notes=results[0].value;
        bNotesSuccessfullyLoaded=true;
    }else{
        failures.push(t('hc_stickynotes','All notes')+': '+(results[0].status==='rejected'
            ? (results[0].reason?.message||results[0].reason)
            : t('hc_stickynotes','Unexpected response: expected a JSON array')));
    }

    if(results[1].status==='fulfilled'){
        const cs=results[1].value;
        categories=Array.isArray(cs?.categories)?cs.categories:[];
        isAdmin=!!cs?.isAdmin;
    }else{
        failures.push(t('hc_stickynotes','Categories')+': '+(results[1].reason?.message||results[1].reason));
    }

    if(results[2].status==='fulfilled'){
        settings=results[2].value||settings;
        fnSyncSidebarPreference(settings.sidebarExpanded!==false);
    }else{
        failures.push(t('hc_stickynotes','Settings')+': '+(results[2].reason?.message||results[2].reason));
    }

    if(results[3].status==='fulfilled'){
        editorMap=(results[3].value&&typeof results[3].value==='object')?results[3].value:{};
    }else{
        // Rich text is optional: core notes still remain fully functional.
        console.warn('[Sticky Notes] editor API unavailable',results[3].reason);
        editorMap={};
    }

    if(!bNotesSuccessfullyLoaded){
        // The initial load failed: do not render misleading zero counters or an empty-board message.
        for(const id of ['sn-stat-total','sn-stat-active','sn-stat-done']){
            const el=$(id);if(el)el.textContent='—';
        }
        const empty=$('sn-empty');if(empty)empty.hidden=true;
        showError(new Error(t('hc_stickynotes','Sticky Notes API:')+' '+failures.join(' | ')), true);
        return;
    }
    await readCounts();
    render();
    renderSettings();
    openDeepLinkedNote();
    openRequestedNewNote();

    if(failures.length){
        showError(new Error(t('hc_stickynotes','Sticky Notes API:')+' '+failures.join(' | ')), true);
    }
}
async function loadCategories(){const cs=await api('/api/categories');categories=Array.isArray(cs?.categories)?cs.categories:[];isAdmin=!!cs?.isAdmin}

function fillCategorySelect(id){$('sn-category').innerHTML=`<option value="">${t('hc_stickynotes','No category')}</option>`+categories.map(c=>`<option value="${c.id}">${esc(c.icon)} ${esc(c.name)}</option>`).join('');$('sn-category').value=id||''}
function renderAssignmentChips(){const box=$('sn-assigned-selected');box.replaceChildren();for(const value of assignmentValues){const button=document.createElement('button');button.type='button';button.dataset.removeAssignee=value;button.textContent=assigneeLabel(value)+' ×';button.title=t('hc_stickynotes','Remove assignment');box.append(button)}box.hidden=assignmentValues.length===0;$('sn-assigned').value=assignmentValues[0]||''}
// Zachováváme revizi z okamžiku otevření editoru, nikoli novější seznamovou revizi.
// Legenda: i=celé číslo, n=poznámka; vedlejší účinek: lokální stav formuláře.
let iEditingRevision=null;
/**
 * Otevře editaci s pevně převzatou revizí, aby seznamová aktualizace nezměnila základ uloženého návrhu.
 * @param {object|null} n Zdrojová poznámka, null pro novou.
 * @returns {void} Připraví a zobrazí formulář; nemění server.
 */
function openEditor(n=null){
    iEditingRevision=n?Number(n.revision)||null:null;
    const oConflict=$('sn-note-conflict');
    if(oConflict){
        oConflict.hidden=true;
        oConflict.textContent='';
    }
    $('sn-id').value=n?.id||'';
    const oCreated=$('sn-created');
    const iCreated=Number(n?.createdAt);
    oCreated.hidden=!n?.id || !(iCreated>0 && Number.isFinite(new Date(iCreated*1000).getTime()));
    oCreated.textContent=oCreated.hidden?'':t('hc_stickynotes','Created on')+' · '+dt(iCreated);
    applyEditorData(n);
    $('sn-color').value=n?.color||'#4f86f7';
    fillCategorySelect(n?.categoryId);
    $('sn-category').onchange=applyEditorAppearance;
    $('sn-type').value=n?.repeatRule?.split('|')[0]||n?.type||'note';
    $('sn-type').disabled=!!n?.id&&n.ownerUid!==uid;
    $('sn-due').disabled=$('sn-type').disabled;
    $('sn-priority').value=n?.priority||'normal';
    assignmentValues=[...(n?.assignedUids||[n?.assignedUid].filter(Boolean))];
    $('sn-assigned-search').value='';
    renderAssignmentChips();
    hideAssigneeResults();
    $('sn-due').value=localDue(n?.dueAt);
    applyEditorAppearance();
    openOverlay('note');
}

let snDeepLinkHandled=false;
function openDeepLinkedNote(){
    if(snDeepLinkHandled)return;
    const raw=new URLSearchParams(window.location.search).get('note');
    if(!raw)return;
    snDeepLinkHandled=true;
    const id=Number(raw);
    const note=notes.find(n=>Number(n.id)===id);
    if(note){
        openEditor(note);
    }else{
        showError(new Error(t('hc_stickynotes','The requested note is unavailable or you no longer have access to it.')));
    }
    try{
        const url=new URL(window.location.href);
        url.searchParams.delete('note');
        history.replaceState(history.state,'',url.pathname+url.search+url.hash);
    }catch(_e){}
}
let snInitialNewHandled=false;
function openRequestedNewNote(){
    if(snInitialNewHandled||snDeepLinkHandled)return;
    const params=new URLSearchParams(window.location.search);
    if(params.get('new')!=='1')return;
    snInitialNewHandled=true;
    openEditor();
    try{
        const url=new URL(window.location.href);
        url.searchParams.delete('new');
        history.replaceState(history.state,'',url.pathname+url.search+url.hash);
    }catch(_e){}
}

/**
 * Uloží prostý obsah i HTML současně; odmítnutí revize zachová rozpracovaný formulář.
 * @returns {Promise<void>} Serverový zápis a po úspěchu nové načtení nástěnky.
 * Vedlejší účinky: API zápis, obnovení seznamu; při HTTP 409 pouze zobrazení varování.
 */
async function saveNote(){
    syncPlainFields();
    const id=$('sn-id').value,due=$('sn-due').value,catId=$('sn-category').value;
    const sType=$('sn-type').value;
    const sPeriod=['daily','weekly','monthly','yearly'].includes(sType)?sType:'';
    if(sPeriod&&!due){
        $('sn-due').focus();
        throw new Error(t('hc_stickynotes','Invalid recurrence'));
    }
    const btn=$('sn-save');btn.disabled=true;
    try{
        const oPayload = {
            title:$('sn-title').value,
            content:$('sn-content').value,
            color:$('sn-color').value,
            categoryId:catId?Number(catId):null,
            type:sPeriod?'task':sType,
            period:sPeriod,
            zone:Intl.DateTimeFormat().resolvedOptions().timeZone||'UTC',
            priority:$('sn-priority').value,
            assignedUid:assignmentValues[0]||null,
            assignedUids:assignmentValues,
            dueAt:due?Math.floor(new Date(due).getTime()/1000):null,
            editor:currentEditorData()
        };
        if(id)oPayload.revision=iEditingRevision;
        try {
            await api(id?`/api/notes/${id}`:'/api/notes',{
                method:id?'PUT':'POST',
                body:JSON.stringify(oPayload)
            });
        } catch (oError) {
            if(oError.isNoteConflict){
                const oConflict=$('sn-note-conflict');
                if(oConflict){
                    oConflict.textContent=t('hc_stickynotes','This note was changed elsewhere. Your draft is still here and was not saved. Copy it before reloading the note.');
                    oConflict.hidden=false;
                }
            }
            throw oError;
        }

        closeAll();
        if(!id){
            $('sn-search').value='';
            document.querySelector('[data-filter="all"]').click();
        }
        await loadAll();
    }finally{
        btn.disabled=false;
    }
}

function categoryMini(c){
 const st=c.style||{},mode=(st.markerMode&&st.markerMode!=='inherit')?st.markerMode:(settings.markerMode||'header');
 const marker=st.markerColor||c.color||'#4f86f7',bg=st.background||settings.baseColor||'#fff59d',paper=st.paperType||'plain';
 const effectiveBg=mode==='full'?marker:bg,text=contrastTextColor(effectiveBg);
 return `<span class="sn-cat-mini sn-marker-${esc(mode)} sn-paper-${esc(paper)}" style="--sn-marker:${esc(marker)};background-color:${esc(effectiveBg)};color:${text}"><span>${esc(c.icon||'📝')}</span><b>${esc(c.name)}</b></span>`;
}
/** Load independent user preferences into the settings form without changing their values. */
/** Keep administrator-only controls out of the ordinary user's settings dialog. */
function renderSettings(){
 fnApplySettingsVisibility();
 $('sn-base-color').value=settings.baseColor||'#fff59d';$('sn-marker-mode').value=settings.markerMode||'header';$('sn-marker-size').value=Number(settings.markerSize)||7;$('sn-sort').value=settings.sortMode||'manual';$('sn-widget-columns').value=Number(settings.widgetColumns)||2;$('sn-widget-rows').value=Number(settings.widgetRows)||4;$('sn-settings-page-size').value=Number(settings.pageSize);$('sn-page-size').value=Number(settings.pageSize);
 $('sn-show-counts').checked=settings.showCounts===true;
 $('sn-show-assignees').checked=settings.showAssignees!==false;
 $('sn-show-categories').checked=settings.showCategories!==false;
 $('sn-show-due-dates').checked=settings.showDueDates!==false;$('sn-layout-width').value=settings.layoutWidth||'full';$('sn-help-mode').checked=!!settings.helpMode;$('sn-random-tilt').checked=settings.randomTilt!==false;$('sn-note-shadow').checked=settings.noteShadow!==false;document.querySelector('#sn-settings-overlay .sn-settings-panel')?.classList.toggle('sn-help-visible',!!settings.helpMode);
 const np=settings.notifications||{},ev=np.events||{};
 $('sn-notify-nextcloud').checked=np.nextcloudEnabled!==false;$('sn-notify-ntfy').checked=!!np.ntfyEnabled;$('sn-ntfy-server').value=np.ntfyServer||'https://ntfy.sh';$('sn-ntfy-topic').value=np.ntfyTopic||'';$('sn-ntfy-token').value='';$('sn-ntfy-clear-token').checked=false;
 const eventMap={'sn-event-assigned-user':'assigned_user','sn-event-assigned-group':'assigned_group','sn-event-shared':'shared','sn-event-completed':'task_completed','sn-event-reopened':'task_reopened','sn-event-due24':'due_24h','sn-event-due1':'due_1h','sn-event-duenow':'due_now'};Object.entries(eventMap).forEach(([id,key])=>{$(id).checked=ev[key]!==false});
 $('sn-ntfy-settings').classList.toggle('sn-disabled',!$('sn-notify-ntfy').checked);
 $('sn-categories-list').innerHTML=categories.map(c=>`<div class="sn-category-list-row${c.canEdit?' sn-category-list-row-editable':''}"${c.canEdit?` data-cat-row="${esc(c.id)}" tabindex="0" title="${t('hc_stickynotes','Edit')}"`:''}><div class="sn-category-list-main">${categoryMini(c)}<div class="sn-category-list-info"><strong>${esc(c.name)}</strong><small>${c.isSystem?t('hc_stickynotes','System category'):t('hc_stickynotes','Personal category')} · ${esc((c.style?.markerMode&&c.style.markerMode!=='inherit')?c.style.markerMode:t('hc_stickynotes','Global style'))}</small></div></div><div class="sn-category-list-actions">${c.canEdit?`<button type="button" data-cat-edit="${c.id}" title="${t('hc_stickynotes','Edit')}">✎</button><button type="button" data-cat-delete="${c.id}" title="${t('hc_stickynotes','Delete')}">🗑</button>`:''}</div></div>`).join('');
}
function updatePreview(){const p=$('sn-style-preview'),base=$('sn-base-color').value,mode=$('sn-marker-mode').value,size=Number($('sn-marker-size').value)||7,mark='#4f86f7';p.style.background=mode==='full'?mark:base;p.style.border='2px solid transparent';p.style.borderTop='0';p.style.borderLeft='0';if(mode==='header')p.style.borderTop=`${size}px solid ${mark}`;if(mode==='left')p.style.borderLeft=`${size}px solid ${mark}`;if(mode==='border')p.style.border=`${size}px solid ${mark}`}
async function openSettings(sTab=null){
    settings=await api('/api/settings');
    oCoreVisibilityPolicy=null;
    if(settings.canManageSecurity===true){
        try{oCoreVisibilityPolicy=await fnReadCoreAboutPolicy();}
        catch(oError){console.warn('[Sticky Notes] Core About policy could not be loaded:',oError);}
    }
    renderSettings();
    fnRenderSecurity();
    oOriginal=settingsSnapshot();
    $('sn-save-info').textContent=t('hc_stickynotes','The × button saves all tabs and closes settings.');
    selectSettingsTab(sTab||sSettingsTab||'layout');
    openOverlay('settings');
}
async function openStyleSettings(){try{const cs=await api('/api/categories');categories=Array.isArray(cs?.categories)?cs.categories:[];isAdmin=!!cs?.isAdmin}catch(err){showError(err)}renderSettings();openOverlay('style');}
// ------------------------------------------------------------------------
/** @returns {Promise<void>} Zapíše osobní předvolby a překreslí nástěnku. */
async function saveSettings(){
    const notificationEvents={
        assigned_user:$('sn-event-assigned-user').checked,
        assigned_group:$('sn-event-assigned-group').checked,shared:$('sn-event-shared').checked,
        task_completed:$('sn-event-completed').checked,task_reopened:$('sn-event-reopened').checked,
        due_24h:$('sn-event-due24').checked,due_1h:$('sn-event-due1').checked,due_now:$('sn-event-duenow').checked
    };
    const token=$('sn-ntfy-token').value.trim();
    settings=await api('/api/settings',{method:'PUT',body:JSON.stringify({
        baseColor:settings.baseColor||'#fff59d',markerMode:settings.markerMode||'header',markerSize:Number(settings.markerSize)||7,
        sortMode:$('sn-sort').value,pageSize:Number($('sn-settings-page-size').value),
        layoutWidth:$('sn-layout-width').value,helpMode:$('sn-help-mode').checked,
        randomTilt:$('sn-random-tilt').checked,noteShadow:$('sn-note-shadow').checked,
        showCounts:$('sn-show-counts').checked,showAssignees:$('sn-show-assignees').checked,
        showCategories:$('sn-show-categories').checked,showDueDates:$('sn-show-due-dates').checked,
        nextcloudEnabled:$('sn-notify-nextcloud').checked,ntfyEnabled:$('sn-notify-ntfy').checked,
        ntfyServer:$('sn-ntfy-server').value.trim(),ntfyTopic:$('sn-ntfy-topic').value.trim(),
        ntfyToken:$('sn-ntfy-clear-token').checked?'':(token===''?null:token),notificationEvents
    })});
    render();
}

let oOriginal={};
let bSavingSettings=false;

// ------------------------------------------------------------------------
/** @returns {object} Přečte rozepsané hodnoty karet pro porovnání bez zápisu. */
function settingsSnapshot(){
    const oParts={personal:[],widget:[],security:[],days:Number($('sn-trash-days').value)};
    for(const hInput of overlays.settings.querySelectorAll('input[id],select[id]')){
        if(hInput.id==='sn-trash-days'||hInput.closest('[data-sn-settings-panel="about"]'))continue;
        const sKey=hInput.id.startsWith('sn-widget-')?'widget':hInput.id.startsWith('sn-security-')?'security':'personal';
        oParts[sKey].push(hInput.type==='checkbox'?hInput.checked:hInput.value);
    }
    for(const sKey of ['personal','widget','security'])oParts[sKey]=JSON.stringify(oParts[sKey]);
    return oParts;
}

// ------------------------------------------------------------------------
/** @returns {Promise<void>} Uloží změněné části při zavření. Při chybě ponechá formulář otevřený. */
async function closeSettings(){
    if(bSavingSettings)return;
    const oCurrent=settingsSnapshot();
    const bAdmin=settings.canManageSecurity===true;
    const bRetention=bAdmin&&oOriginal.days!==oCurrent.days;
    const hInfo=$('sn-save-info');
    bSavingSettings=true;
    $('sn-settings-x').disabled=true;
    overlays.settings.inert=true;
    try{
        if(bRetention&&oCurrent.days&&!await confirmAction(
            t('hc_stickynotes','Permanently delete expired trash and history for all users?'),
            t('hc_stickynotes','Retention in days (all users)')+' · '+oCurrent.days)){
            selectSettingsTab('security');
            return;
        }
        hInfo.textContent=t('hc_stickynotes','Saving settings…');
        if(oCurrent.personal!==oOriginal.personal){
            await saveSettings();
            oOriginal.personal=oCurrent.personal;
            $('sn-page-size').value=String(settings.pageSize);
            currentPage=1;
        }
        if(settings.canManageWidget===true&&oCurrent.widget!==oOriginal.widget){
            const oResult=await api('/api/settings/widget',{method:'PUT',body:JSON.stringify({
                columns:Number($('sn-widget-columns').value),rows:Number($('sn-widget-rows').value),
            })});
            settings.widgetColumns=oResult.widgetColumns;
            settings.widgetRows=oResult.widgetRows;
            oOriginal.widget=oCurrent.widget;
        }
        if(bAdmin&&oCurrent.security!==oOriginal.security){
            await fnSaveSecurity();
            oOriginal.security=oCurrent.security;
        }
        if(bRetention){
            const oResult=await api('/api/settings/retention',{method:'PUT',body:JSON.stringify({
                days:oCurrent.days,confirmed:oCurrent.days>0,
            })});
            settings.trashDays=oResult.trashDays;
            oOriginal.days=oCurrent.days;
        }
        await readCounts();
        render();
        closeAll();
    }catch(oError){
        hInfo.textContent=oError.message;
        showError(oError);
    }finally{
        overlays.settings.inert=false;
        $('sn-settings-x').disabled=false;
        bSavingSettings=false;
    }
}

async function testNtfy(){const status=$('sn-ntfy-test-status'),btn=$('sn-test-ntfy');status.textContent=t('hc_stickynotes','Saving settings…');btn.disabled=true;try{await saveSettings();await api('/api/settings/ntfy/test',{method:'POST',body:'{}'});status.textContent=t('hc_stickynotes','Test notification sent.');try{oCore.notifications.success(t('hc_stickynotes','Test notification sent.'),{dedupeKey:'hc_stickynotes:ntfy-test',cooldownMs:1500});}catch(_e){}}catch(err){status.textContent=err?.message||String(err);throw err}finally{btn.disabled=false}}

const categoryIcons=['📝','📌','📋','✅','⭐','🏠','🛒','💼','💡','🔧','🔔','📅','🎯','❤️','👨‍👩‍👧','🚗','💰','📚','🍽️','💊','⚡','🌱','🎁','✈️','🏃','🧹','🐾','📞','💻','🔒'];
// Nabídka vlastní historie nevyužívá automatické vyplňování prohlížeče ani jeho top-layer.
function categoryNameSuggestions(sQuery){
    const fnFold=sValue=>String(sValue??'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLocaleLowerCase();
    const sFilter=fnFold(String(sQuery??'').trim());
    const aNames=[...aRecentCategoryNames,...categories.map(oCategory=>oCategory?.name)];
    const oSeen=new Set();
    return aNames.filter(sName=>{
        if(typeof sName!=='string')return false;
        const sValue=sName.trim(),sKey=fnFold(sValue);
        if(!sValue||oSeen.has(sKey)||!sKey.includes(sFilter))return false;
        oSeen.add(sKey);
        return true;
    }).slice(0,7);
}
function rememberCategoryName(sName){
    const sValue=String(sName??'').trim();
    if(!sValue)return;
    aRecentCategoryNames=[sValue,...aRecentCategoryNames.filter(sItem=>sItem.toLocaleLowerCase()!==sValue.toLocaleLowerCase())].slice(0,15);
    try{window.localStorage.setItem(sCategoryNameHistoryKey,JSON.stringify(aRecentCategoryNames));}catch(_e){}
}
let aVisibleCategoryNameSuggestions=[];
let nActiveCategoryNameSuggestion=-1;
function hideCategoryNameSuggestions(){
    const oList=$('sn-cat-name-suggestions');
    if(oList)oList.hidden=true;
    aVisibleCategoryNameSuggestions=[];nActiveCategoryNameSuggestion=-1;
    $('sn-cat-name')?.setAttribute('aria-expanded','false');
    $('sn-cat-name')?.removeAttribute('aria-activedescendant');
}
function positionCategoryNameSuggestions(){
    const oInput=$('sn-cat-name'),oList=$('sn-cat-name-suggestions');
    if(!oInput||!oList||oList.hidden)return;
    const oRect=oInput.getBoundingClientRect(),oViewport=window.visualViewport;
    const nLeft=oViewport?.offsetLeft||0,nTop=oViewport?.offsetTop||0;
    const nRight=nLeft+(oViewport?.width||window.innerWidth),nBottom=nTop+(oViewport?.height||window.innerHeight);
    const nWidth=Math.min(Math.max(180,oRect.width),Math.max(180,nRight-nLeft-20));
    const nX=Math.max(nLeft+10,Math.min(oRect.left,nRight-nWidth-10));
    const nBelow=nBottom-oRect.bottom-12,nAbove=oRect.top-nTop-12;
    const bAbove=nBelow<120&&nAbove>nBelow;
    const nHeight=Math.min(230,Math.max(60,(bAbove?nAbove:nBelow)-8));
    oList.style.left=nX+'px';oList.style.width=nWidth+'px';oList.style.maxHeight=nHeight+'px';
    oList.style.top=(bAbove?Math.max(nTop+8,oRect.top-nHeight-6):oRect.bottom+6)+'px';
}
function renderCategoryNameSuggestions(){
    const oInput=$('sn-cat-name'),oList=$('sn-cat-name-suggestions');
    if(!oInput||!oList||$('sn-category-editor')?.hidden)return;
    const aItems=categoryNameSuggestions(oInput.value);
    aVisibleCategoryNameSuggestions=aItems;nActiveCategoryNameSuggestion=-1;
    oList.replaceChildren();
    for(let i=0;i<aItems.length;i++){
        const oItem=document.createElement('button');
        oItem.type='button';oItem.className='sn-cat-name-option';
        oItem.id='sn-cat-name-option-'+i;oItem.setAttribute('role','option');
        oItem.setAttribute('aria-selected','false');oItem.textContent=aItems[i];oItem.title=aItems[i];
        oItem.addEventListener('pointerdown',oEvent=>oEvent.preventDefault());
        oItem.addEventListener('click',()=>selectCategoryNameSuggestion(i));
        oList.append(oItem);
    }
    oList.hidden=!aItems.length;
    oInput.setAttribute('aria-expanded',String(!!aItems.length));
    if(aItems.length)positionCategoryNameSuggestions();
}
function selectCategoryNameSuggestion(nIndex){
    const sName=aVisibleCategoryNameSuggestions[nIndex];
    if(typeof sName!=='string')return;
    const oInput=$('sn-cat-name');oInput.value=sName;
    oInput.dispatchEvent(new Event('input',{bubbles:true}));
    oInput.focus();
    hideCategoryNameSuggestions();
}
function moveCategoryNameSuggestion(nDirection){
    if(!aVisibleCategoryNameSuggestions.length)return;
    const nCount=aVisibleCategoryNameSuggestions.length;
    nActiveCategoryNameSuggestion=(nActiveCategoryNameSuggestion+nDirection+nCount)%nCount;
    const oInput=$('sn-cat-name');
    const oList=$('sn-cat-name-suggestions');
    [...oList.children].forEach((oItem,nIndex)=>oItem.setAttribute('aria-selected',String(nIndex===nActiveCategoryNameSuggestion)));
    oInput.setAttribute('aria-activedescendant','sn-cat-name-option-'+nActiveCategoryNameSuggestion);
}
function setupCategoryNameSuggestions(){
    const oInput=$('sn-cat-name'),oList=document.createElement('div');
    oList.id='sn-cat-name-suggestions';oList.className='sn-cat-name-suggestions';
    oList.setAttribute('role','listbox');oList.hidden=true;
    document.body.appendChild(oList);
    // Automaticke zamereni pri otevreni editoru nesmi zobrazit historii.
    // Historii otevrit teprve pri skutecnem kliknuti nebo psani do pole.
    oInput.addEventListener('click',renderCategoryNameSuggestions);
    oInput.addEventListener('input',renderCategoryNameSuggestions);
    oInput.addEventListener('keydown',oEvent=>{
        if(oEvent.key==='Escape'&&!oList.hidden){oEvent.preventDefault();oEvent.stopPropagation();hideCategoryNameSuggestions();return;}
        if(oEvent.key==='ArrowDown'||oEvent.key==='ArrowUp'){
            if(oList.hidden)renderCategoryNameSuggestions();
            if(oList.hidden)return;
            oEvent.preventDefault();moveCategoryNameSuggestion(oEvent.key==='ArrowDown'?1:-1);
        }else if(oEvent.key==='Enter'&&!oList.hidden&&nActiveCategoryNameSuggestion>=0){
            oEvent.preventDefault();selectCategoryNameSuggestion(nActiveCategoryNameSuggestion);
        }
    });
    document.addEventListener('pointerdown',oEvent=>{
        if(!oList.hidden&&oEvent.target!==oInput&&!oList.contains(oEvent.target))hideCategoryNameSuggestions();
    });
    document.addEventListener('scroll',positionCategoryNameSuggestions,true);
    window.addEventListener('resize',positionCategoryNameSuggestions);
    window.visualViewport?.addEventListener('resize',positionCategoryNameSuggestions);
    window.visualViewport?.addEventListener('scroll',positionCategoryNameSuggestions);
}

// Plovoucí paleta ikon není součástí gridu formuláře a neovlivňuje jeho rozložení.
function categoryIconPickerGeometry(anchor,viewport){
    const margin=10,gap=7;
    const maxWidth=Math.max(1,viewport.width-2*margin);
    const width=Math.min(342,maxWidth);
    const bottom=viewport.top+viewport.height;
    const below=Math.max(0,bottom-anchor.bottom-margin-gap);
    const above=Math.max(0,anchor.top-viewport.top-margin-gap);
    const openAbove=below<210&&above>below;
    const available=openAbove?above:below;
    const height=Math.max(1,Math.min(252,available,viewport.height-2*margin));
    const left=Math.max(viewport.left+margin,Math.min(anchor.left,viewport.left+viewport.width-margin-width));
    const top=openAbove?anchor.top-gap-height:anchor.bottom+gap;
    return {left:Math.round(left),top:Math.round(Math.max(viewport.top+margin,Math.min(top,bottom-margin-height))),width:Math.round(width),height:Math.round(height)};
}
function positionCategoryIconPicker(){
    const box=$('sn-icon-picker'),trigger=$('sn-icon-current');
    if(!box||box.hidden||!trigger)return;
    const anchor=trigger.getBoundingClientRect(),vp=visualViewportBox();
    if(anchor.bottom<vp.top||anchor.top>vp.top+vp.height){hideCategoryIconPicker();return;}
    const position=categoryIconPickerGeometry(anchor,vp);
    box.style.left=position.left+'px';box.style.top=position.top+'px';
    box.style.width=position.width+'px';box.style.maxHeight=position.height+'px';
}
function hideCategoryIconPicker(){
    const box=$('sn-icon-picker'),trigger=$('sn-icon-current');
    if(box)box.hidden=true;
    if(trigger)trigger.setAttribute('aria-expanded','false');
}
function toggleCategoryIconPicker(){
    const box=$('sn-icon-picker'),trigger=$('sn-icon-current');
    if(!box||!trigger)return;
    if(!box.hidden){hideCategoryIconPicker();return;}
    box.hidden=false;trigger.setAttribute('aria-expanded','true');
    positionCategoryIconPicker();
}
function buildIconPicker(){
    const box=$('sn-icon-picker');
    if(!box)return;
    box.innerHTML=categoryIcons.map(icon=>`<button type="button" data-icon="${icon}" title="${icon}">${icon}</button>`).join('');
    // Portál do body obchází overflow:auto modálního dialogu.
    document.body.appendChild(box);
}

function updateCategoryPreview(){const p=$('sn-category-live-preview');if(!p)return;const name=$('sn-cat-name').value.trim()||t('hc_stickynotes','Category'),icon=$('sn-cat-icon').value||'📝',mode0=$('sn-cat-marker-mode').value||'inherit',mode=mode0==='inherit'?(settings.markerMode||'header'):mode0,marker=$('sn-cat-marker-color').value||$('sn-cat-color').value||'#4f86f7',bg=$('sn-cat-background').value||'#fff59d',paper=$('sn-cat-paper-type').value||'plain';p.className='sn-category-live-preview sn-live-'+mode+' sn-paper-'+paper;p.style.setProperty('--sn-live-marker',marker);const effectiveBg=mode==='full'?marker:bg;p.style.backgroundColor=effectiveBg;p.style.setProperty('--sn-preview-text',contrastTextColor(effectiveBg));$('sn-category-live-category').textContent=`${icon} ${name}`;}
function openCategoryEditor(c=null){hideCategoryIconPicker();hideCategoryNameSuggestions();const st=c?.style||{};$('sn-cat-id').value=c?.id||'';$('sn-cat-name').value=c?.name||'';$('sn-cat-color').value=c?.color||'#4f86f7';$('sn-cat-icon').value=c?.icon||'📝';$('sn-icon-current').textContent=$('sn-cat-icon').value;$('sn-cat-marker-mode').value=st.markerMode||'inherit';$('sn-cat-background').value=st.background||settings.baseColor||'#fff59d';$('sn-cat-paper-type').value=st.paperType||'plain';$('sn-cat-marker-color').value=st.markerColor||c?.color||'#4f86f7';$('sn-cat-system-wrap').hidden=!isAdmin;$('sn-cat-system').checked=!!c?.isSystem;$('sn-category-editor').hidden=false;updateCategoryPreview();$('sn-cat-name').focus()}
function closeCategoryEditor(){hideCategoryIconPicker();hideCategoryNameSuggestions();$('sn-category-editor').hidden=true}
async function saveCategory(){const id=$('sn-cat-id').value,btn=$('sn-save-category');btn.disabled=true;try{await api(id?`/api/categories/${id}`:'/api/categories',{method:id?'PUT':'POST',body:JSON.stringify({name:$('sn-cat-name').value,color:$('sn-cat-color').value,icon:$('sn-cat-icon').value,isSystem:$('sn-cat-system').checked,markerMode:$('sn-cat-marker-mode').value,background:$('sn-cat-background').value,markerColor:$('sn-cat-marker-color').value,paperType:$('sn-cat-paper-type').value})});rememberCategoryName($('sn-cat-name').value);closeCategoryEditor();await loadCategories();renderSettings();render()}finally{btn.disabled=false}}


function positionAssigneeResults(){
    const input=$('sn-assigned-search');
    const box=$('sn-assigned-results');
    if(!input||!box||box.hidden)return;

    const rect=input.getBoundingClientRect();
    const vp=visualViewportBox();
    const margin=10;
    const gap=6;
    const desired=Math.min(300,Math.max(140,Math.floor(vp.height*0.42)));
    const vpBottom=vp.top+vp.height;
    const vpRight=vp.left+vp.width;
    const below=Math.max(0,vpBottom-rect.bottom-margin-gap);
    const above=Math.max(0,rect.top-vp.top-margin-gap);
    const openAbove=below<140&&above>below;
    const available=openAbove?above:below;
    const maxHeight=Math.max(96,Math.min(desired,Math.max(96,available)));
    const width=Math.min(Math.max(rect.width,Math.min(280,vp.width-margin*2)),vp.width-margin*2);
    const minLeft=vp.left+margin;
    const maxLeft=Math.max(minLeft,vpRight-width-margin);
    const left=Math.max(minLeft,Math.min(rect.left,maxLeft));
    const top=openAbove
        ? Math.max(vp.top+margin,rect.top-gap-maxHeight)
        : Math.min(vpBottom-maxHeight-margin,rect.bottom+gap);

    box.classList.add('sn-picker-floating');
    box.style.left=`${Math.round(left)}px`;
    box.style.top=`${Math.round(top)}px`;
    box.style.width=`${Math.round(width)}px`;
    box.style.maxHeight=`${Math.round(maxHeight)}px`;
}
function hideAssigneeResults(){
    const box=$('sn-assigned-results');
    if(!box)return;
    box.hidden=true;
    box.classList.remove('sn-picker-floating');
    box.style.left='';box.style.top='';box.style.width='';box.style.maxHeight='';
}

async function searchAssignees(q=''){
    // Výběr příjemců nevyhledává všechny uživatele při pouhém otevření.
    if(q.trim().length<2){hideAssigneeResults();return;}
    const r=await api('/api/users?q='+encodeURIComponent(q));
    const users=(r.users||[]).map(x=>({...x,type:'user',value:x.id}));
    const groups=(r.groups||[]).map(x=>({...x,type:'group',value:'group:'+x.id}));
    const box=$('sn-assigned-results');

    let html='';
    if(users.length){
        html+=`<div class="sn-picker-section">${t('hc_stickynotes','Users')}</div>`;
        html+=users.map(x=>`<button type="button" data-assignee="${esc(x.value)}"><span>👤</span><span><strong>${esc(x.displayName)}</strong><small>${esc(x.id)}</small></span></button>`).join('');
    }
    if(groups.length){
        html+=`<div class="sn-picker-section">${t('hc_stickynotes','Groups')}</div>`;
        html+=groups.map(x=>`<button type="button" data-assignee="${esc(x.value)}"><span>👥</span><span><strong>${esc(x.displayName)}</strong><small>${esc(x.id)}</small></span></button>`).join('');
    }
    if(!html){
        html=`<div class="sn-picker-empty">${t('hc_stickynotes','No users or groups found')}</div>`;
    }
    box.innerHTML=html;
    box.hidden=false;
    requestAnimationFrame(positionAssigneeResults);
}
function selectAssignee(value){
    if(assignmentValues.length>=32&&!assignmentValues.includes(value)){showError(new Error(t('hc_stickynotes','Maximum 32 assignees per note.')));return}
    if(!assignmentValues.includes(value))assignmentValues.push(value);
    $('sn-assigned-search').value='';
    hideAssigneeResults();
    renderAssignmentChips();
}
function clearAssignee(value){
    assignmentValues=assignmentValues.filter(item=>item!==value);
    renderAssignmentChips();
    hideAssigneeResults();
}
async function openShare(n){sharingNote=n;$('sn-share-search').value='';$('sn-share-results').innerHTML='';renderShares();openOverlay('share')}
function renderShares(){$('sn-current-shares').innerHTML=(sharingNote?.shares||[]).map(s=>`<div class="sn-share-chip">${esc(s.shareType)}: ${esc(s.shareWith)} (${esc(s.permission)}) ${sharingNote.ownerUid===uid?`<button type="button" data-unshare="${s.id}">×</button>`:''}</div>`).join('')}
async function searchTargets(q){if(q.trim().length<2){$('sn-share-results').innerHTML='';return}const r=await api('/api/users?q='+encodeURIComponent(q));const rows=[...(r.users||[]).map(x=>({...x,type:'user'})),...(r.groups||[]).map(x=>({...x,type:'group'}))];$('sn-share-results').innerHTML=rows.map(x=>`<button type="button" data-target-type="${x.type}" data-target-id="${esc(x.id)}">${x.type==='user'?'👤':'👥'} ${esc(x.displayName)} <small>${esc(x.id)}</small></button>`).join('')}

/**
 * @param {number|null} nTimestamp Termín v sekundách.
 * @returns {string} Místní datum pro datetime-local bez převodu na čas UTC ve formuláři.
 */
function localDue(nTimestamp){
    if(!nTimestamp)return '';
    const oDate=new Date(nTimestamp*1000);
    return new Date(oDate.getTime()-oDate.getTimezoneOffset()*60000).toISOString().slice(0,16);
}

/**
 * @param {string} sOperation Přesun nebo export.
 * @param {Array} aNotes Vlastní vybrané lístečky.
 * @returns {Promise<object>} Odpověď dávkového API, případně atomický zápis.
 */
async function sendBatch(sOperation,aNotes){
    const aItems=aNotes.map(oNote=>({id:Number(oNote.id),revision:Number(oNote.revision)}));
    return api('/api/batch',{method:'POST',body:JSON.stringify({operation:sOperation,items:aItems})});
}

/**
 * @param {object} oFile JSON s ověřeným označením formátu.
 * @returns {Promise<object>} Vloží soukromé kopie a vrátí počet položek.
 */
async function ingestNotes(oFile){
    return api('/api/import',{method:'POST',body:JSON.stringify({format:oFile.format,notes:oFile.notes})});
}

/**
 * @param {object} oNote Vlastní lísteček nebo šablona.
 * @param {boolean} bTemplate Uložit šablonu místo otevření návrhu.
 * @returns {Promise<void>} Načte aktuální formátování a otevře nový návrh nebo uloží šablonu.
 */
async function copyNote(oNote,bTemplate){
    const oFile=await sendBatch('export',[oNote]);
    const oRow=oFile.notes[0];
    if(bTemplate){
        oRow.storageState=4;
        await ingestNotes(oFile);
        $('sn-search').value='';
        categoryFilter=0;
        document.querySelector('[data-filter="templates"]').click();
        return;
    }
    openEditor({
        title:oRow.title,content:oRow.content,color:oRow.color,categoryId:oNote.categoryId,
        priority:oRow.priority,type:oRow.type,editor:oRow.editor,
    });
}

/**
 * @param {object} oNote Zdrojová karta vlastníka.
 * @returns {void} Otevře nabídku vytvoření kopie nebo soukromé šablony.
 */
function copyMenu(oNote){
    const hBox=document.createElement('div');
    hBox.style.cssText='display:flex;flex-wrap:wrap;gap:8px';
    let oDialog;
    for(const [bTemplate,sLabel] of [[false,t('hc_stickynotes','Duplicate')],[true,t('hc_stickynotes','Save as template')]]){
        const hButton=document.createElement('button');
        hButton.type='button';
        hButton.textContent=sLabel;
        hButton.onclick=()=>{
            oDialog.close('action');
            copyNote(oNote,bTemplate).catch(showError);
        };
        hBox.append(hButton);
    }
    oDialog=oCore.dialogs.open({
        title:t('hc_stickynotes','Duplicate'),content:hBox,size:'small',closeLabel:t('hc_stickynotes','Close'),
    });
}

/**
 * @param {object} oData Export ověřený serverem.
 * @returns {void} Zahájí stažení lokálního souboru JSON.
 */
function downloadNotes(oData){
    const oBlob=new Blob([JSON.stringify(oData)],{type:'application/json'});
    const hLink=document.createElement('a');
    hLink.href=URL.createObjectURL(oBlob);
    hLink.download='hc_stickynotes-'+new Date().toISOString().slice(0,10)+'.json';
    document.body.append(hLink);
    hLink.click();
    hLink.remove();
    setTimeout(()=>URL.revokeObjectURL(hLink.href),30000);
}

// ------------------------------------------------------------------------
/**
 * @param {boolean} bExport Samostatný výběr pro export místo přesunů.
 * @returns {void} Zobrazí jen vlastní položky aktuálního pohledu přes všechny stránky.
 */
function openBatch(bExport=false){
    if(bExport&&filter==='trash')return;
    const aNotes=orderedNotes(viewNotes().filter(oNote=>oNote.ownerUid===uid&&visible(oNote)));
    const hBox=document.createElement('div');
    const hList=document.createElement('div');
    const hAll=document.createElement('input');
    const hLabel=document.createElement('label');
    const hCount=document.createElement('strong');
    const hStatus=document.createElement('p');
    const hActions=document.createElement('div');
    hList.style.cssText='max-height:42vh;overflow:auto;margin:10px 0';
    hActions.style.cssText='display:flex;flex-wrap:wrap;gap:6px';
    hStatus.setAttribute('role','status');
    hAll.type='checkbox';
    hAll.disabled=!aNotes.length;
    hLabel.append(hAll,' '+t('hc_stickynotes','My notes')+' · ',hCount);
    hBox.append(hLabel,hList,hActions,hStatus);
    const aChecks=aNotes.map(oNote=>{
        const hRow=document.createElement('label');
        hRow.style.cssText='display:block;overflow-wrap:anywhere;padding:5px 0';
        const hCheck=document.createElement('input');
        hCheck.type='checkbox';
        hRow.append(hCheck,' '+(oNote.title||oNote.content.slice(0,75)||t('hc_stickynotes','Untitled note')));
        hList.append(hRow);
        return hCheck;
    });
    const fnSelected=()=>aNotes.filter((oNote,nIndex)=>aChecks[nIndex].checked);
    const fnSync=()=>{
        const nCount=fnSelected().length;
        hCount.textContent=nCount+' / '+aNotes.length;
        hAll.checked=nCount>0&&nCount===aNotes.length;
        hAll.indeterminate=nCount>0&&nCount<aNotes.length;
        hStatus.textContent=nCount>100?t('hc_stickynotes','Invalid selection'):'';
        for(const hButton of hActions.children)hButton.disabled=!nCount||nCount>100;
    };
    hAll.onchange=()=>{
        for(const hCheck of aChecks)hCheck.checked=hAll.checked;
        fnSync();
    };
    hList.onchange=fnSync;
    const aActions=[];
    if(bExport){
        aActions.push(['export',t('hc_stickynotes','Export JSON')]);
    }else if(filter==='trash'){
        aActions.push(['restore',t('hc_stickynotes','Restore')]);
    }else{
        if(!isStoredView())aActions.push(['archive',t('hc_stickynotes','Archive')]);
        if(filter==='archive')aActions.push(['unarchive',t('hc_stickynotes','Unarchive')]);
        aActions.push(['trash',t('hc_stickynotes','Move to trash')]);
    }
    const oDialog=oCore.dialogs.open({
        title:bExport?t('hc_stickynotes','Export JSON'):t('hc_stickynotes','Bulk actions'),
        content:hBox,closeLabel:t('hc_stickynotes','Close'),
    });
    for(const [sAction,sLabel] of aActions){
        const hButton=document.createElement('button');
        hButton.type='button';
        hButton.textContent=sLabel;
        hButton.onclick=async()=>{
            const aSelection=fnSelected();
            if(sAction!=='export'&&!await confirmAction(sLabel+' · '+aSelection.length+'?',t('hc_stickynotes','Bulk actions')))return;
            for(const hItem of [...aChecks,hAll,...hActions.children])hItem.disabled=true;
            try{
                const oResult=await sendBatch(sAction,aSelection);
                if(sAction==='export'){
                    downloadNotes(oResult);
                }else{
                    oDialog.close('action');
                    await loadAll();
                    if(isStoredView())await refreshFolder();
                }
            }catch(oError){
                hStatus.textContent=oError.message;
            }finally{
                for(const hItem of [...aChecks,hAll,...hActions.children])hItem.disabled=false;
            }
        };
        hActions.append(hButton);
    }
    fnSync();
    if(!aNotes.length)hStatus.textContent=t('hc_stickynotes','No sticky notes yet.');
}

/**
 * @param {File} oFile Lokální export do 5 MiB.
 * @returns {Promise<void>} Po potvrzení předá JSON serveru a obnoví zobrazení.
 */
async function importNotes(oFile){
    if(!oFile)return;
    if(oFile.size>5242880)throw new Error(t('hc_stickynotes','File too large'));
    let oData;
    try{
        oData=JSON.parse(await oFile.text());
    }catch{
        throw new Error(t('hc_stickynotes','Invalid notes file'));
    }
    if(oData?.format!=='hc_stickynotes/1'||!Array.isArray(oData.notes)||!oData.notes.length||oData.notes.length>100){
        throw new Error(t('hc_stickynotes','Invalid notes file'));
    }
    if(!await confirmAction(t('hc_stickynotes','Import private copies?')+' ('+oData.notes.length+')',t('hc_stickynotes','Import JSON')))return;
    const oResult=await ingestNotes(oData);
    await loadAll();
    if(isStoredView())await refreshFolder();
    oCore.dialogs.open({
        title:t('hc_stickynotes','Import JSON'),content:'✓ '+oResult.count+' / '+oData.notes.length,
        closeLabel:t('hc_stickynotes','Close'),actions:[{label:t('hc_stickynotes','Close')}],
    });
}

$('sn-bulk').onclick=()=>openBatch(false);
$('sn-export').onclick=()=>openBatch(true);
$('sn-import').onclick=()=>$('sn-import-file').click();
$('sn-import-file').onchange=()=>{
    const oFile=$('sn-import-file').files[0];
    $('sn-import-file').value='';
    importNotes(oFile).catch(showError);
};

const oNewNoteButton=document.createElement('button');
oNewNoteButton.type='button';
oNewNoteButton.className='sn-sidebar-new-note primary';
oNewNoteButton.textContent='＋ '+t('hc_stickynotes','New sticky note');
oNewNoteButton.title=t('hc_stickynotes','New sticky note');
oNewNoteButton.addEventListener('click',()=>openEditor());
$('sn-toolbar-actions').append(oNewNoteButton);
// Core provides the New note action, mounted once in the left sidebar (also in the touch drawer).
// About is available exclusively in Application settings -> About.
// Shared Core owns its content, policy, credits and restricted rendering.
// No duplicate sidebar item or independent About controller is created here.

$('sn-save').onclick=()=>saveNote().catch(showError);
$('sn-help-mode').onchange=()=>document.querySelector('#sn-settings-overlay .sn-settings-panel')?.classList.toggle('sn-help-visible',$('sn-help-mode').checked);
$('sn-security-notifications').onchange=()=>{
    const bEnabled=$('sn-security-notifications').checked;
    $('sn-security-nextcloud').disabled=!bEnabled;
    $('sn-security-ntfy').disabled=!bEnabled;
};
$('sn-notify-ntfy').onchange=()=>$('sn-ntfy-settings').classList.toggle('sn-disabled',!$('sn-notify-ntfy').checked);
$('sn-test-ntfy').onclick=()=>testNtfy().catch(showError);

buildIconPicker();
setupCategoryNameSuggestions();
['sn-cat-name','sn-cat-color','sn-cat-marker-mode','sn-cat-background','sn-cat-marker-color','sn-cat-paper-type'].forEach(id=>{$(id)?.addEventListener('input',updateCategoryPreview);$(id)?.addEventListener('change',updateCategoryPreview)});
$('sn-icon-current').onclick=toggleCategoryIconPicker;
$('sn-icon-picker').onclick=e=>{
    const b=e.target.closest('[data-icon]');if(!b)return;
    $('sn-cat-icon').value=b.dataset.icon;
    $('sn-icon-current').textContent=b.dataset.icon;
    hideCategoryIconPicker();
    $('sn-icon-current').focus();
    updateCategoryPreview();
};
// Kliknutí mimo paletu, změna rozměrů či posun dialogu.
document.addEventListener('pointerdown',e=>{
    const picker=$('sn-icon-picker');
    if(picker&&!picker.hidden&&!picker.contains(e.target)&&!$('sn-icon-current').contains(e.target))hideCategoryIconPicker();
});
document.addEventListener('scroll',positionCategoryIconPicker,true);
window.addEventListener('resize',positionCategoryIconPicker);
window.visualViewport?.addEventListener('resize',positionCategoryIconPicker);
window.visualViewport?.addEventListener('scroll',positionCategoryIconPicker);
$('sn-cat-name').addEventListener('input',updateCategoryPreview);
$('sn-cat-color').addEventListener('input',updateCategoryPreview);
$('sn-add-category').onclick=()=>openCategoryEditor();
$('sn-cancel-category').onclick=closeCategoryEditor;
$('sn-save-category').onclick=()=>saveCategory().catch(showError);
['sn-base-color','sn-marker-mode','sn-marker-size'].forEach(id=>$(id).addEventListener('input',()=>{updatePreview();if(!$('sn-category-editor').hidden)updateCategoryPreview()}));
$('sn-assigned-search').addEventListener('focus',()=>searchAssignees($('sn-assigned-search').value).catch(showError));
$('sn-assigned-search').addEventListener('input',e=>{clearTimeout(timer);timer=setTimeout(()=>searchAssignees(e.target.value).catch(showError),200)});
$('sn-assigned-results').onclick=e=>{
    const b=e.target.closest('[data-assignee]');if(!b)return;
    const value=b.dataset.assignee;
    const label=(value.startsWith('group:')?'👥 ':'👤 ')+b.querySelector('strong').textContent;
    selectAssignee(value);
};
$('sn-assigned-selected').onclick=e=>{const button=e.target.closest('[data-remove-assignee]');if(button)clearAssignee(button.dataset.removeAssignee)};
document.addEventListener('scroll',positionAssigneeResults,true);
const nCoreTopOffset=Number.parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--header-height'))||50;
const oCoreLayoutController=oCore.layout.observe(oAppShell,{topOffset:nCoreTopOffset,onResize:()=>{
    syncVisualViewport();
    positionAssigneeResults();
    requestAnimationFrame(()=>{alignEditorPaper();alignRenderedPapers();});
}});
const fnDocumentPointerDown=(e)=>{
    const picker=e.target.closest?.('.sn-assignee-picker');
    if(!picker)hideAssigneeResults();
};
document.addEventListener('pointerdown',fnDocumentPointerDown);
$('sn-sort').onchange=()=>{currentPage=1;settings.sortMode=$('sn-sort').value;saveSettings().catch(showError)};
$('sn-search').oninput=()=>{currentPage=1;render()};

$('sn-page-size').value=Number(settings.pageSize);
$('sn-page-size').onchange=()=>{
    settings.pageSize=Number($('sn-page-size').value)||0;
    $('sn-settings-page-size').value=settings.pageSize;
    currentPage=1;
    saveSettings().catch(showError);
};
$('sn-page-first').onclick=()=>{currentPage=1;render()};
$('sn-page-prev').onclick=()=>{if(currentPage>1){currentPage--;render()}};
$('sn-page-next').onclick=()=>{currentPage++;render()};
$('sn-page-last').onclick=()=>{
    const filtered=orderedNotes(viewNotes().filter(visible));
    const ps=Number(settings.pageSize)||Math.max(filtered.length,1);
    currentPage=Math.max(1,Math.ceil(filtered.length/ps));
    render();
};

document.querySelectorAll('.sn-filters [data-filter]').forEach(hButton=>{
    hButton.onclick=()=>{
        document.querySelectorAll('.sn-filters [data-filter]').forEach(hItem=>hItem.classList.toggle('active',hItem===hButton));
        filter=hButton.dataset.filter;
        currentPage=1;
        if(filter==='all')categoryFilter=0;
        void refreshFolder();
    };
});
$('sn-category-filters').onclick=e=>{const b=e.target.closest('[data-cat]');if(b){categoryFilter=Number(b.dataset.cat);currentPage=1;render()}};
$('sn-board').onclick=async e=>{const b=e.target.closest('button');
    if(!b)return;
    const n=viewNotes().find(x=>x.id==b.closest('.sn-card')?.dataset.id);if(!n)return;try{
    if(b.dataset.act==='owner'){
        oCore.dialogs.open({
            title:t('hc_stickynotes','Owner')+' · '+n.ownerUid,
            content:t('hc_stickynotes',n.canEdit?'Can edit':'View only')+' — '+t('hc_stickynotes','Only owner can delete'),
            closeLabel:t('hc_stickynotes','Close'),
            actions:[{label:t('hc_stickynotes','Close')}],
        });
    }else if(b.dataset.act==='copy'){
        copyMenu(n);
    }else if(b.dataset.act==='use-template'){
        await copyNote(n,false);
    }else if(b.dataset.act==='history'){
        await openHistory(n);
    }else if(b.dataset.move){
        const sOperation=b.dataset.move;
        if(sOperation.startsWith('trash')&&!await confirmAction(t('hc_stickynotes','Move this note to trash?'),t('hc_stickynotes','Move to trash')))return;
        if(sOperation==='archive'&&!await confirmAction(t('hc_stickynotes','Archive this note for everyone?'),t('hc_stickynotes','Archive note')))return;
        b.disabled=true;
        try{
            await api(`/api/notes/${n.id}/move`,{method:'POST',body:JSON.stringify({operation:sOperation,revision:Number(n.revision)})});
            await loadAll();
            if(isStoredView())await refreshFolder();
        }finally{
            b.disabled=false;
        }
    }else if(b.dataset.act==='pin'){
        const id=Number(n.id),pins=new Set((settings.pinnedNoteIds||[]).map(Number));
        if(pins.has(id))pins.delete(id);else pins.add(id);
        settings.pinnedNoteIds=[...pins];
        await saveLayout();render();
    }else if(b.dataset.act==='edit'){
        openEditor(n);
    }else if(b.dataset.act==='share'){
        await openShare(n);
    }else if(b.dataset.act==='complete'){
        b.disabled=true;
        try{
            const oSaved=await api(`/api/notes/${n.id}/complete`,{
                method:'POST',body:JSON.stringify({revision:Number(n.revision)}),
            });
            await loadAll();
            if(n.repeatRule&&!n.completedAt&&oSaved.dueAt){
                oCore.notifications.success('🔁 '+t('hc_stickynotes','Due date')+' · '+dt(oSaved.dueAt));
            }
        }finally{
            b.disabled=false;
        }
    }
    }catch(err){showError(err)}
};

$('sn-board').addEventListener('dblclick',e=>{
    if(isStoredView())return;
    if(e.target.closest('button,a,input,select,textarea,[contenteditable="true"]'))return;
    const card=e.target.closest('.sn-card');
    if(!card)return;
    const n=notes.find(x=>String(x.id)===String(card.dataset.id));
    if(n)openEditor(n);
});

// Double-click opens only categories the current user is allowed to edit.
// Interactive action buttons are excluded so delete remains explicit and confirmed.
function handleCategoryRowDblClick(oEvent){
    if(oEvent.target.closest('button,a,input,select,textarea,[contenteditable="true"]'))return;
    const oRow=oEvent.target.closest('[data-cat-row]');
    if(!oRow)return;
    const oCategory=category(oRow.dataset.catRow);
    if(oCategory?.canEdit)openCategoryEditor(oCategory);
}
function handleCategoryRowKeydown(oEvent){
    if(oEvent.key!=='Enter'&&oEvent.key!==' ')return;
    const oRow=oEvent.target.closest('[data-cat-row]');
    if(!oRow||oEvent.target!==oRow)return;
    const oCategory=category(oRow.dataset.catRow);
    if(!oCategory?.canEdit)return;
    oEvent.preventDefault();
    openCategoryEditor(oCategory);
}
$('sn-categories-list').addEventListener('dblclick',handleCategoryRowDblClick);
$('sn-categories-list').addEventListener('keydown',handleCategoryRowKeydown);

$('sn-categories-list').onclick=async e=>{const ed=e.target.closest('[data-cat-edit]'),del=e.target.closest('[data-cat-delete]');if(ed)openCategoryEditor(category(ed.dataset.catEdit));if(del&&await confirmAction(t('hc_stickynotes','Delete this category?'),t('hc_stickynotes','Delete category'))){try{await api(`/api/categories/${del.dataset.catDelete}`,{method:'DELETE'});await loadCategories();renderSettings();render()}catch(err){showError(err)}}};

/*
 * 2026-12-05 / 2.0.32: Pointer-based manual ordering for touch devices.
 * The touch grip alone has touch-action:none; dragging the rest of a card
 * never suppresses normal mobile vertical scrolling or note action buttons.
 * Hungarian notation: o=DOM/object, s=string, a=array, n=number, i=integer,
 * b=boolean, fn=function. Layout API and pin-group semantics match desktop DnD.
 */
let oTouchReorder=null;
let bTouchReorderSaving=false;
const oStickyBoard=$('sn-board');
function fnTouchReorderScrollHost(){
    let oParent=oStickyBoard.parentElement;
    while(oParent&&oParent!==document.body){
        const sOverflow=getComputedStyle(oParent).overflowY;
        if(/auto|scroll/.test(sOverflow)&&oParent.scrollHeight>oParent.clientHeight+2)return oParent;
        oParent=oParent.parentElement;
    }
    return document.scrollingElement||document.documentElement;
}
function fnTouchReorderTarget(){
    const oState=oTouchReorder;
    if(!oState||!oState.moved)return;
    const oHit=document.elementFromPoint(oState.x,oState.y);
    const oCard=oHit?.closest?.('.sn-card');
    const nTargetId=Number(oCard?.dataset.id||0);
    const bEligible=!!oCard&&oCard!==oState.card&&
        pinnedIds().has(oState.id)===pinnedIds().has(nTargetId);
    if(oState.target)oState.target.classList.remove('sn-touch-drop-target');
    oState.target=bEligible?oCard:null;
    if(oState.target)oState.target.classList.add('sn-touch-drop-target');
}
function fnTouchReorderAutoScroll(){
    const oState=oTouchReorder;
    if(!oState||!oState.moved)return;
    oState.frame=0;
    const oHost=oState.scrollHost;
    const bDocument=oHost===document.scrollingElement||oHost===document.documentElement;
    const oRect=bDocument?{top:0,bottom:window.innerHeight}:oHost.getBoundingClientRect();
    const nMargin=Math.min(66,Math.max(28,(oRect.bottom-oRect.top)/5));
    let nDelta=0;
    if(oState.y<oRect.top+nMargin)nDelta=-Math.ceil((oRect.top+nMargin-oState.y)/nMargin*13);
    else if(oState.y>oRect.bottom-nMargin)nDelta=Math.ceil((oState.y-(oRect.bottom-nMargin))/nMargin*13);
    if(nDelta){
        const nPrevious=oHost.scrollTop;
        oHost.scrollTop=Math.max(0,nPrevious+nDelta);
        if(oHost.scrollTop!==nPrevious){
            // Scrolling moves the hit-tested cards even when the finger is stationary.
            fnTouchReorderTarget();
            oState.frame=requestAnimationFrame(fnTouchReorderAutoScroll);
        }
    }
}
function fnTouchReorderMove(oEvent){
    const oState=oTouchReorder;
    if(!oState||oEvent.pointerId!==oState.pointerId)return;
    oState.x=oEvent.clientX;oState.y=oEvent.clientY;
    const nDx=oState.x-oState.startX,nDy=oState.y-oState.startY;
    if(!oState.moved&&Math.hypot(nDx,nDy)<6)return;
    if(!oState.moved){
        oState.moved=true;
        oState.card.classList.add('sn-touch-dragging');
        oState.card.style.pointerEvents='none';
    }
    oEvent.preventDefault();
    oState.card.style.transform=`translate3d(${nDx}px,${nDy}px,0) rotate(var(--sn-tilt,0deg))`;
    fnTouchReorderTarget();
    if(oState.frame)cancelAnimationFrame(oState.frame);
    oState.frame=requestAnimationFrame(fnTouchReorderAutoScroll);
}
function fnTouchReorderCleanup(){
    const oState=oTouchReorder;
    if(!oState)return;
    window.removeEventListener('pointermove',fnTouchReorderMove);
    window.removeEventListener('pointerup',fnTouchReorderEnd);
    window.removeEventListener('pointercancel',fnTouchReorderCancel);
    if(oState.frame)cancelAnimationFrame(oState.frame);
    oState.target?.classList.remove('sn-touch-drop-target');
    oState.card.classList.remove('sn-touch-dragging');
    oState.card.style.removeProperty('pointer-events');
    oState.card.style.removeProperty('transform');
    try{if(oState.handle.hasPointerCapture?.(oState.pointerId))oState.handle.releasePointerCapture(oState.pointerId)}catch(_oError){}
    oTouchReorder=null;
}
async function fnCommitNoteReorder(nMovedId,nTargetId){
    if(settings.sortMode!=='manual'||bTouchReorderSaving||nMovedId===nTargetId)return;
    const oPins=pinnedIds();
    if(oPins.has(nMovedId)!==oPins.has(nTargetId))return;
    const aOrder=orderedNotes(notes).map(oNote=>Number(oNote.id));
    const nFrom=aOrder.indexOf(nMovedId),nTo=aOrder.indexOf(nTargetId);
    if(nFrom<0||nTo<0)return;
    aOrder.splice(nTo,0,aOrder.splice(nFrom,1)[0]);
    const aPrevious=[...(settings.noteOrder||[])];
    settings.noteOrder=aOrder;
    bTouchReorderSaving=true;
    try{await saveLayout();render();}
    catch(oError){settings.noteOrder=aPrevious;render();showError(oError);}
    finally{bTouchReorderSaving=false;}
}
function fnTouchReorderEnd(oEvent){
    const oState=oTouchReorder;
    if(!oState||oEvent.pointerId!==oState.pointerId)return;
    const nSourceId=oState.id;
    const nTargetId=oState.moved?Number(oState.target?.dataset.id||0):0;
    fnTouchReorderCleanup();
    if(nTargetId)fnCommitNoteReorder(nSourceId,nTargetId);
}
function fnTouchReorderCancel(oEvent){
    if(oTouchReorder&&oEvent.pointerId===oTouchReorder.pointerId)fnTouchReorderCleanup();
}
oStickyBoard.addEventListener('click',oEvent=>{
    if(oEvent.target.closest('.sn-touch-reorder-handle')){
        oEvent.preventDefault();oEvent.stopPropagation();
    }
},true);
oStickyBoard.addEventListener('pointerdown',oEvent=>{
    const oHandle=oEvent.target.closest('.sn-touch-reorder-handle');
    if(!oHandle||oTouchReorder||bTouchReorderSaving||settings.sortMode!=='manual'||
        (oEvent.pointerType!=='touch'&&oEvent.pointerType!=='pen')||!oEvent.isPrimary)return;
    const oCard=oHandle.closest('.sn-card');
    if(!oCard||oEvent.button!==0)return;
    oEvent.preventDefault();
    oTouchReorder={pointerId:oEvent.pointerId,id:Number(oCard.dataset.id),card:oCard,
        handle:oHandle,target:null,moved:false,frame:0,scrollHost:fnTouchReorderScrollHost(),
        startX:oEvent.clientX,startY:oEvent.clientY,x:oEvent.clientX,y:oEvent.clientY};
    try{oHandle.setPointerCapture?.(oEvent.pointerId)}catch(_oError){}
    window.addEventListener('pointermove',fnTouchReorderMove,{passive:false});
    window.addEventListener('pointerup',fnTouchReorderEnd);
    window.addEventListener('pointercancel',fnTouchReorderCancel);
});

$('sn-board').addEventListener('dragstart',e=>{
    const card=e.target.closest('.sn-card');
    if(!card||settings.sortMode!=='manual'||e.target.closest('.sn-touch-reorder-handle')){e.preventDefault();return;}
    draggedNoteId=Number(card.dataset.id);
    card.classList.add('sn-dragging');
    e.dataTransfer.effectAllowed='move';
});
$('sn-board').addEventListener('dragend',e=>{
    e.target.closest('.sn-card')?.classList.remove('sn-dragging');
    draggedNoteId=null;
});
$('sn-board').addEventListener('dragover',e=>{
    const target=e.target.closest('.sn-card');if(settings.sortMode!=='manual'||!target||draggedNoteId===null)return;
    const pins=pinnedIds();
    if(pins.has(draggedNoteId)!==pins.has(Number(target.dataset.id)))return;
    e.preventDefault();
    e.dataTransfer.dropEffect='move';
});
$('sn-board').addEventListener('drop',async e=>{
    const target=e.target.closest('.sn-card');if(settings.sortMode!=='manual'||!target||draggedNoteId===null)return;
    const targetId=Number(target.dataset.id);
    if(targetId===draggedNoteId)return;
    const pins=pinnedIds();
    if(pins.has(draggedNoteId)!==pins.has(targetId))return;
    e.preventDefault();
    await fnCommitNoteReorder(draggedNoteId,targetId);
});

$('sn-share-search').oninput=e=>{clearTimeout(timer);timer=setTimeout(()=>searchTargets(e.target.value).catch(showError),250)};
$('sn-share-results').onclick=async e=>{const b=e.target.closest('[data-target-id]');if(!b)return;try{await api(`/api/notes/${sharingNote.id}/shares`,{method:'POST',body:JSON.stringify({shareType:b.dataset.targetType,shareWith:b.dataset.targetId,permission:$('sn-share-permission').value})});await loadAll();sharingNote=notes.find(x=>x.id==sharingNote.id);renderShares()}catch(err){showError(err)}};
$('sn-current-shares').onclick=async e=>{const b=e.target.closest('[data-unshare]');if(!b)return;try{await api(`/api/notes/${sharingNote.id}/shares/${b.dataset.unshare}`,{method:'DELETE'});await loadAll();sharingNote=notes.find(x=>x.id==sharingNote.id);renderShares()}catch(err){showError(err)}};

let snSavedRange=null;
let snActiveEditable=$('sn-rich-body');
const SN_EMOJI_CATEGORIES=[
    {id:'recent',icon:'🕘',label:'Recent',items:[]},
    {id:'smileys',icon:'😀',label:'Smileys',items:['😀','😃','😄','😁','😆','😅','😂','🤣','🥲','😊','😇','🙂','🙃','😉','😌','😍','🥰','😘','😗','😙','😚','😋','😛','😝','😜','🤪','🤨','🧐','🤓','😎','🥸','🤩','🥳','🙂‍↕️','😏','😒','🙂‍↔️','😞','😔','😟','😕','🙁','☹️','😣','😖','😫','😩','🥺','😢','😭','😤','😠','😡','🤬','🤯','😳','🥵','🥶','😱','😨','😰','😥','😓','🤗','🤔','🫣','🤭','🫢','🫡','🤫','🫠','🤥','😶','🫥','😐','🫤','😑','🫨','😬','🙄','😯','😦','😧','😮','😲','🥱','😴','🤤','😪','😵','😵‍💫','🤐','🥴','🤢','🤮','🤧','😷','🤒','🤕','🤑','🤠','😈','👿','👹','👺','🤡','💩','👻','💀','☠️','👽','👾','🤖']},
    {id:'people',icon:'👋',label:'People',items:['👋','🤚','🖐️','✋','🖖','🫱','🫲','🫳','🫴','🫷','🫸','👌','🤌','🤏','✌️','🤞','🫰','🤟','🤘','🤙','👈','👉','👆','🖕','👇','☝️','🫵','👍','👎','✊','👊','🤛','🤜','👏','🙌','🫶','👐','🤲','🤝','🙏','✍️','💅','🤳','💪','🦾','🦿','🦵','🦶','👂','🦻','👃','🧠','🫀','🫁','🦷','🦴','👀','👁️','👅','👄','🫦','👶','🧒','👦','👧','🧑','👱','👨','🧔','👩','🧓','👴','👵','🙍','🙎','🙅','🙆','💁','🙋','🧏','🙇','🤦','🤷','👮','👷','💂','🕵️','👩‍⚕️','👨‍🌾','👩‍🍳','👨‍🎓','👩‍🎤','👨‍🏫','👩‍🏭','👨‍💻','👩‍💼','👨‍🔧','👩‍🔬','👨‍🎨','👩‍🚒','👨‍✈️','👩‍🚀','👨‍⚖️']},
    {id:'animals',icon:'🐶',label:'Animals',items:['🐶','🐱','🐭','🐹','🐰','🦊','🐻','🐼','🐻‍❄️','🐨','🐯','🦁','🐮','🐷','🐽','🐸','🐵','🙈','🙉','🙊','🐒','🐔','🐧','🐦','🐤','🐣','🐥','🦆','🦅','🦉','🦇','🐺','🐗','🐴','🦄','🐝','🪱','🐛','🦋','🐌','🐞','🐜','🪰','🪲','🪳','🦟','🦗','🕷️','🦂','🐢','🐍','🦎','🦖','🦕','🐙','🦑','🪼','🦐','🦞','🦀','🐡','🐠','🐟','🐬','🐳','🐋','🦈','🦭','🐊','🐅','🐆','🦓','🦍','🦧','🦣','🐘','🦛','🦏','🐪','🐫','🦒','🦘','🦬','🐃','🐂','🐄','🫏','🐎','🐖','🐏','🐑','🦙','🐐','🦌','🫎','🐕','🐩','🦮','🐕‍🦺','🐈','🐈‍⬛','🪽','🪶','🐓','🦃','🦤','🦚','🦜','🦢','🪿','🦩','🕊️','🐇','🦝','🦨','🦡','🦫','🦦','🦥','🐁','🐀','🐿️','🦔']},
    {id:'food',icon:'🍕',label:'Food',items:['🍏','🍎','🍐','🍊','🍋','🍋‍🟩','🍌','🍉','🍇','🍓','🫐','🍈','🍒','🍑','🥭','🍍','🥥','🥝','🍅','🍆','🥑','🥦','🫛','🥬','🥒','🌶️','🫑','🌽','🥕','🫒','🧄','🧅','🥔','🍠','🫚','🥐','🥯','🍞','🥖','🥨','🧀','🥚','🍳','🧈','🥞','🧇','🥓','🥩','🍗','🍖','🌭','🍔','🍟','🍕','🫓','🥪','🥙','🧆','🌮','🌯','🫔','🥗','🥘','🫕','🥫','🍝','🍜','🍲','🍛','🍣','🍱','🥟','🦪','🍤','🍙','🍚','🍘','🍥','🥠','🥮','🍢','🍡','🍧','🍨','🍦','🥧','🧁','🍰','🎂','🍮','🍭','🍬','🍫','🍿','🍩','🍪','🌰','🥜','🍯','🥛','☕','🫖','🍵','🧃','🥤','🧋','🧊']},
    {id:'activities',icon:'⚽',label:'Activities',items:['⚽','🏀','🏈','⚾','🥎','🎾','🏐','🏉','🥏','🎱','🪀','🏓','🏸','🏒','🏑','🥍','🏏','🪃','🥅','⛳','🪁','🏹','🎣','🤿','🥊','🥋','🎽','🛹','🛼','🛷','⛸️','🥌','🎿','⛷️','🏂','🪂','🏋️','🤼','🤸','⛹️','🤺','🤾','🏌️','🏇','🧘','🏄','🏊','🤽','🚣','🧗','🚵','🚴','🏆','🥇','🥈','🥉','🏅','🎖️','🏵️','🎗️','🎫','🎟️','🎪','🤹','🎭','🩰','🎨','🎬','🎤','🎧','🎼','🎹','🥁','🪘','🎷','🎺','🪗','🎸','🪕','🎻','🪈','🎲','♟️','🎯','🎳','🎮','🎰','🧩']},
    {id:'travel',icon:'🚗',label:'Travel',items:['🚗','🚕','🚙','🚌','🚎','🏎️','🚓','🚑','🚒','🚐','🛻','🚚','🚛','🚜','🦯','🦽','🦼','🛴','🚲','🛵','🏍️','🛺','🚨','🚔','🚍','🚘','🚖','🚡','🚠','🚟','🚃','🚋','🚞','🚝','🚄','🚅','🚈','🚂','🚆','🚇','🚊','🚉','✈️','🛫','🛬','🛩️','💺','🛰️','🚀','🛸','🚁','🛶','⛵','🚤','🛥️','🛳️','⛴️','🚢','⚓','🛟','⛽','🚧','🚦','🚥','🗺️','🗿','🗽','🗼','🏰','🏯','🏟️','🎡','🎢','🎠','⛲','⛱️','🏖️','🏝️','🏜️','🌋','⛰️','🏕️','⛺','🛖','🏠','🏡','🏢','🏥','🏦','🏨','🏪','🏫','🏭','🏛️','⛪','🕌','🛕','🕍','⛩️','🕋']},
    {id:'objects',icon:'💡',label:'Objects',items:['⌚','📱','📲','💻','⌨️','🖥️','🖨️','🖱️','🖲️','🕹️','🗜️','💽','💾','💿','📀','📼','📷','📸','📹','🎥','📽️','🎞️','📞','☎️','📟','📠','📺','📻','🎙️','🎚️','🎛️','🧭','⏱️','⏲️','⏰','🕰️','⌛','⏳','📡','🔋','🪫','🔌','💡','🔦','🕯️','🪔','🧯','🛢️','💸','💵','💴','💶','💷','🪙','💳','🧾','💎','⚖️','🪜','🧰','🪛','🔧','🔨','⚒️','🛠️','⛏️','🪚','🔩','⚙️','🪤','🧱','⛓️','🧲','🔫','💣','🧨','🪓','🔪','🗡️','⚔️','🛡️','🚬','⚰️','🪦','⚱️','🏺','🔮','📿','🧿','🪬','💈','⚗️','🔭','🔬','🕳️','🩹','🩺','🩻','🩼','💊','💉','🩸','🧬','🦠','🧫','🧪','🌡️','🧹','🪠','🧺','🧻','🚽','🚿','🛁','🪥','🪒','🧴','🧷','🧹','🧽','🪣','🧼','🫧','🛎️','🔑','🗝️','🚪','🪑','🛋️','🛏️','🧸','🪞','🪟','🛍️','🛒','🎁','🎈','🎏','🎀','🪄','🪅','🎊','🎉','🪩','🪆','🖼️','🧵','🪡','🧶','🪢','👓','🕶️','🥽','🥼','🦺','👔','👕','👖','🧣','🧤','🧥','🧦','👗','👘','🥻','🩱','🩲','🩳','👙','👚','🪭','👛','👜','👝','🎒','🩴','👞','👟','🥾','🥿','👠','👡','🩰','👢','🪮','👑','👒','🎩','🎓','🧢','🪖','⛑️','📿','💄','💍','💼']},
    {id:'symbols',icon:'❤️',label:'Symbols',items:['❤️','🩷','🧡','💛','💚','💙','🩵','💜','🤎','🖤','🩶','🤍','💔','❤️‍🔥','❤️‍🩹','❣️','💕','💞','💓','💗','💖','💘','💝','💟','☮️','✝️','☪️','🕉️','☸️','✡️','🔯','🕎','☯️','☦️','🛐','⛎','♈','♉','♊','♋','♌','♍','♎','♏','♐','♑','♒','♓','🆔','⚛️','☢️','☣️','📴','📳','🈶','🈚','🈸','🈺','🈷️','✴️','🆚','💮','🉐','㊙️','㊗️','🈴','🈵','🈹','🈲','🅰️','🅱️','🆎','🆑','🅾️','🆘','❌','⭕','🛑','⛔','📛','🚫','💯','💢','♨️','🚷','🚯','🚳','🚱','🔞','📵','🚭','❗','❕','❓','❔','‼️','⁉️','🔅','🔆','〽️','⚠️','🚸','🔱','⚜️','🔰','♻️','✅','🈯','💹','❇️','✳️','❎','🌐','💠','Ⓜ️','🌀','💤','🏧','🚾','♿','🅿️','🛗','🛂','🛃','🛄','🛅','🚹','🚺','🚼','⚧️','🚻','🚮','🎦','📶','🈁','🔣','ℹ️','🔤','🔡','🔠','🆖','🆗','🆙','🆒','🆕','🆓','0️⃣','1️⃣','2️⃣','3️⃣','4️⃣','5️⃣','6️⃣','7️⃣','8️⃣','9️⃣','🔟','#️⃣','*️⃣','▶️','⏸️','⏯️','⏹️','⏺️','⏭️','⏮️','⏩','⏪','🔀','🔁','🔂','◀️','🔼','🔽','⏫','⏬','➡️','⬅️','⬆️','⬇️','↗️','↘️','↙️','↖️','↕️','↔️','↪️','↩️','⤴️','⤵️','🔃','🔄','🎵','🎶','➕','➖','➗','✖️','🟰','♾️','💲','™️','©️','®️','〰️','➰','➿','🔚','🔙','🔛','🔝','🔜','✔️','☑️','🔘','🔴','🟠','🟡','🟢','🔵','🟣','🟤','⚫','⚪','🟥','🟧','🟨','🟩','🟦','🟪','🟫','⬛','⬜','◼️','◻️','◾','◽','▪️','▫️','🔶','🔷','🔸','🔹','🔺','🔻','💠','🔳','🔲']},
    {id:'flags',icon:'🚩',label:'Flags',items:['🏁','🚩','🎌','🏴','🏳️','🏳️‍🌈','🏳️‍⚧️','🏴‍☠️','🇨🇿','🇸🇰','🇩🇪','🇦🇹','🇵🇱','🇺🇦','🇫🇷','🇮🇹','🇪🇸','🇵🇹','🇳🇱','🇧🇪','🇩🇰','🇸🇪','🇳🇴','🇫🇮','🇮🇸','🇮🇪','🇬🇧','🇨🇭','🇭🇺','🇷🇴','🇧🇬','🇭🇷','🇸🇮','🇬🇷','🇹🇷','🇺🇸','🇨🇦','🇲🇽','🇧🇷','🇦🇷','🇯🇵','🇰🇷','🇨🇳','🇮🇳','🇦🇺','🇳🇿','🇿🇦','🇪🇺']}
];
let snEmojiCategory='smileys';
function rememberEditorSelection(){
    const sel=window.getSelection();
    if(!sel||!sel.rangeCount)return;
    const r=sel.getRangeAt(0);
    const title=$('sn-rich-title'),body=$('sn-rich-body');
    if(title.contains(r.commonAncestorContainer)){snSavedRange=r.cloneRange();snActiveEditable=title;}
    else if(body.contains(r.commonAncestorContainer)){snSavedRange=r.cloneRange();snActiveEditable=body;}
}
function restoreEditorSelection(){
    const target=snActiveEditable||$('sn-rich-body');
    target.focus();
    const sel=window.getSelection();
    if(snSavedRange&&sel){sel.removeAllRanges();sel.addRange(snSavedRange);}
}
function getRecentEmoji(){
    try{
        const sNewKey='hc_stickynotes.recentEmoji';
        const sOldKey='stickynotes.recentEmoji';
        if(localStorage.getItem(sNewKey)===null&&localStorage.getItem(sOldKey)!==null){
            localStorage.setItem(sNewKey,localStorage.getItem(sOldKey)||'[]');
        }
        return JSON.parse(localStorage.getItem(sNewKey)||'[]').filter(Boolean).slice(0,28);
    }catch(_e){return []}
}
function rememberRecentEmoji(emoji){
    const list=[emoji,...getRecentEmoji().filter(e=>e!==emoji)].slice(0,28);
    try{localStorage.setItem('hc_stickynotes.recentEmoji',JSON.stringify(list))}catch(_e){}
}
function emojiCategoryItems(id){
    if(id==='recent')return getRecentEmoji();
    return SN_EMOJI_CATEGORIES.find(c=>c.id===id)?.items||[];
}
function renderEmojiPicker(){
    const q=safeLower($('sn-emoji-search')?.value).trim();
    $('sn-emoji-tabs').innerHTML=SN_EMOJI_CATEGORIES.map(c=>`<button type="button" data-emoji-cat="${c.id}" class="${snEmojiCategory===c.id?'active':''}" title="${esc(t('hc_stickynotes',c.label))}">${c.icon}</button>`).join('');
    let items=[];
    if(q){
        SN_EMOJI_CATEGORIES.filter(c=>c.id!=='recent').forEach(c=>{
            const sLabel=String(c.label??'');
            const sTranslated=t('hc_stickynotes',sLabel);
            if(safeLower(sLabel).includes(q)||safeLower(sTranslated??sLabel).includes(q))items.push(...(Array.isArray(c.items)?c.items:[]));
        });
        if(!items.length)items=SN_EMOJI_CATEGORIES.filter(c=>c.id!=='recent').flatMap(c=>c.items).filter(e=>e.includes(q));
    }else items=emojiCategoryItems(snEmojiCategory);
    items=[...new Set(items)];
    $('sn-emoji-grid').innerHTML=items.length?items.map(e=>`<button type="button" data-emoji="${e}" title="${e}">${e}</button>`).join(''):`<div class="sn-emoji-empty">${esc(t('hc_stickynotes','No emoji found.'))}</div>`;
}
function openEmojiPicker(){
    const picker=$('sn-emoji-picker');
    const recent=getRecentEmoji();
    if(recent.length)snEmojiCategory='recent';
    $('sn-emoji-search').value='';
    picker.hidden=false;picker.setAttribute('aria-hidden','false');
    renderEmojiPicker();
}
function closeEmojiPicker(){const p=$('sn-emoji-picker');p.hidden=true;p.setAttribute('aria-hidden','true');}
function insertEmoji(emoji){
    restoreEditorSelection();
    document.execCommand('insertText',false,emoji);
    rememberEditorSelection();rememberRecentEmoji(emoji);syncPlainFields();closeEmojiPicker();
}
['sn-rich-title','sn-rich-body'].forEach(id=>{
    $(id).addEventListener('keyup',rememberEditorSelection);
    $(id).addEventListener('mouseup',rememberEditorSelection);
    $(id).addEventListener('focus',()=>{snActiveEditable=$(id);rememberEditorSelection()});
    $(id).addEventListener('input',()=>{syncPlainFields();requestAnimationFrame(alignEditorPaper)});
});
const fnSelectionChange=()=>{
    const active=document.activeElement;
    if(active===$('sn-rich-title')||active===$('sn-rich-body'))rememberEditorSelection();
};
document.addEventListener('selectionchange',fnSelectionChange);
document.querySelectorAll('.sn-rich-toolbar [data-cmd]').forEach(btn=>btn.addEventListener('mousedown',e=>e.preventDefault()));
document.querySelectorAll('.sn-rich-toolbar [data-cmd]').forEach(btn=>btn.addEventListener('click',()=>{
    restoreEditorSelection();
    document.execCommand(btn.dataset.cmd,false,null);
    rememberEditorSelection();
    syncPlainFields();
    requestAnimationFrame(alignEditorPaper);
}));
$('sn-block-format').onchange=e=>{restoreEditorSelection();document.execCommand('formatBlock',false,e.target.value);rememberEditorSelection();syncPlainFields();requestAnimationFrame(alignEditorPaper);};
$('sn-insert-link').onmousedown=e=>e.preventDefault();
$('sn-insert-link').onclick=async()=>{const sUrl=await fnPromptLinkUrl();if(sUrl){restoreEditorSelection();document.execCommand('createLink',false,sUrl);rememberEditorSelection();syncPlainFields();}};
$('sn-remove-link').onmousedown=e=>e.preventDefault();
$('sn-remove-link').onclick=()=>{restoreEditorSelection();document.execCommand('unlink');rememberEditorSelection();syncPlainFields();};
$('sn-insert-table').onmousedown=e=>e.preventDefault();
$('sn-insert-table').onclick=()=>{restoreEditorSelection();document.execCommand('insertHTML',false,'<table><tbody><tr><td>1</td><td>2</td></tr><tr><td>3</td><td>4</td></tr></tbody></table><p><br></p>');rememberEditorSelection();syncPlainFields();};
$('sn-insert-check').onmousedown=e=>e.preventDefault();
$('sn-insert-check').onclick=()=>{restoreEditorSelection();document.execCommand('insertHTML',false,'<p>☐&nbsp;</p>');rememberEditorSelection();syncPlainFields();};
$('sn-insert-emoji').onmousedown=e=>{e.preventDefault();rememberEditorSelection();};
$('sn-insert-emoji').onclick=()=>{$('sn-emoji-picker').hidden?openEmojiPicker():closeEmojiPicker();};
$('sn-emoji-close').onclick=closeEmojiPicker;
$('sn-emoji-search').oninput=renderEmojiPicker;
$('sn-emoji-tabs').onclick=e=>{const b=e.target.closest('[data-emoji-cat]');if(!b)return;snEmojiCategory=b.dataset.emojiCat;$('sn-emoji-search').value='';renderEmojiPicker();};
$('sn-emoji-grid').onclick=e=>{const b=e.target.closest('[data-emoji]');if(!b)return;insertEmoji(b.dataset.emoji);};

let bCleanedUp=false;
function fnCleanup(){
    if(bCleanedUp)return;
    bCleanedUp=true;
    window.removeEventListener('error',fnGlobalError);
    document.removeEventListener('keydown',fnDocumentKeydown);
    document.removeEventListener('scroll',positionAssigneeResults,true);
    if(typeof fnDocumentPointerDown==='function')document.removeEventListener('pointerdown',fnDocumentPointerDown);
    if(typeof fnSelectionChange==='function')document.removeEventListener('selectionchange',fnSelectionChange);
    clearTimeout(timer);
    clearTimeout(showError._timer);
    fnTouchReorderCleanup();
    try{oCoreLayoutController?.destroy();}catch(_e){}
    try{oStickyAboutController?.destroy?.();}catch(_e){}
    try{oAppShell.fnDestroySidebar?.();}catch(_e){}
}
window.addEventListener('pagehide',fnCleanup,{once:true});
window.addEventListener('beforeunload',fnCleanup,{once:true});
syncVisualViewport();
oRoot.dataset.coreGuardState='mounted';
fnCoreLog('info','Sticky Notes frontend started.',{sAppVersion:oRoot.dataset.appVersion,sCoreVersion:oCore.version});
await loadAll();
})();
window.HcStickyNotesMountPromise = fnStickyNotesMount;
})();
