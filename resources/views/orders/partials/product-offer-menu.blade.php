<div class="d-inline-block" x-data="orderOfferMenu">
    <button type="button" class="badge border text-bg-primary-subtle text-primary-emphasis border-primary"
            style="font-size: 10px;" x-ref="trigger" @click="toggle()" @keydown="keydown($event)"
            :aria-expanded="open" aria-haspopup="dialog" :aria-controls="'order-product-offers-{{ $surface }}-' + p.id"
            :aria-label="'View offers for ' + p.name">
        <i class="bi bi-tags me-1" aria-hidden="true"></i> View Offers (<span x-text="getProductPromotions(p).length"></span>)
    </button>
    <template x-teleport="body">
        <div class="dropdown-menu users-action-menu order-offer-popover shadow show" x-ref="menu"
             :id="'order-product-offers-{{ $surface }}-' + p.id" role="dialog" aria-label="Applicable product offers"
             x-show="open" x-cloak @keydown="keydown($event)" @click.outside="outside($event)">
            <div class="d-flex justify-content-between align-items-center gap-2 px-3 py-2 border-bottom">
                <strong class="small">Applicable Offers</strong>
                <button type="button" class="btn-close" aria-label="Close product offers" @click="close(true)"></button>
            </div>
            <div class="order-offer-list" role="list">
                <template x-for="(promo, index) in getProductPromotions(p)" :key="index">
                    <div class="dropdown-item text-wrap border-bottom py-2" tabindex="0" role="listitem">
                        <div class="d-flex align-items-start gap-2">
                            <i class="bi mt-1" :class="promo.icon + ' text-' + promo.color" aria-hidden="true"></i>
                            <div class="min-w-0">
                                <div class="fw-bold small mb-1" x-text="promo.title"></div>
                                <div class="small text-body-secondary" x-html="promo.tooltip"></div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </template>
</div>
