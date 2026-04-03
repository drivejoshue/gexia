<style>
    .record-shell{
        display:flex;
        flex-direction:column;
        gap:1rem;
    }

    .record-hero,
    .record-card{
        border:1px solid rgba(15,23,42,.08);
        border-radius:24px;
        background:var(--tblr-bg-surface, #fff);
        box-shadow:0 14px 40px rgba(15,23,42,.05);
        overflow:hidden;
    }

    .record-hero{
        position:relative;
        background:
            radial-gradient(circle at top right, rgba(37,99,235,.09), transparent 28%),
            linear-gradient(180deg, rgba(15,23,42,.025), rgba(15,23,42,0));
    }

    .record-hero .card-body,
    .record-card .card-body{
        padding:1.15rem 1.2rem;
    }

    .record-card .card-header{
        padding:1rem 1.2rem .95rem;
        background:linear-gradient(180deg, rgba(15,23,42,.03), rgba(15,23,42,0));
        border-bottom:1px solid rgba(15,23,42,.06);
    }

    .record-eyebrow{
        font-size:.78rem;
        letter-spacing:.08em;
        text-transform:uppercase;
        color:var(--tblr-secondary);
        margin-bottom:.45rem;
    }

    .record-title{
        margin:0;
        font-size:1.55rem;
        font-weight:700;
        line-height:1.15;
        color:var(--tblr-body-color);
    }

    .record-subtitle{
        margin-top:.42rem;
        color:var(--tblr-secondary);
        font-size:.95rem;
        max-width:78ch;
    }

    .record-badges{
        display:flex;
        flex-wrap:wrap;
        gap:.5rem;
        margin-top:.95rem;
    }

    .record-badge{
        display:inline-flex;
        align-items:center;
        gap:.4rem;
        padding:.48rem .72rem;
        border-radius:999px;
        font-size:.82rem;
        font-weight:600;
        border:1px solid rgba(15,23,42,.08);
        background:#fff;
        color:var(--tblr-body-color);
    }

    .record-badge.is-green{
        background:rgba(34,197,94,.10);
        color:#166534;
        border-color:rgba(34,197,94,.18);
    }

    .record-badge.is-red{
        background:rgba(239,68,68,.10);
        color:#991b1b;
        border-color:rgba(239,68,68,.18);
    }

    .record-badge.is-blue{
        background:rgba(59,130,246,.10);
        color:#1d4ed8;
        border-color:rgba(59,130,246,.18);
    }

    .record-badge.is-amber{
        background:rgba(245,158,11,.11);
        color:#92400e;
        border-color:rgba(245,158,11,.18);
    }

    .record-actions{
        display:flex;
        flex-wrap:wrap;
        gap:.65rem;
        justify-content:flex-end;
    }

    .record-kpi-grid{
        display:grid;
        grid-template-columns:repeat(5,minmax(0,1fr));
        gap:.85rem;
        margin-top:1rem;
    }

    .record-kpi{
        border:1px solid rgba(15,23,42,.08);
        border-radius:20px;
        background:rgba(255,255,255,.82);
        padding:.95rem 1rem;
        min-height:102px;
    }

    .record-kpi-top{
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:.75rem;
        margin-bottom:.45rem;
    }

    .record-kpi-label{
        font-size:.76rem;
        text-transform:uppercase;
        letter-spacing:.05em;
        color:var(--tblr-secondary);
    }

    .record-kpi-icon{
        width:2rem;
        height:2rem;
        display:grid;
        place-items:center;
        border-radius:14px;
        background:rgba(15,23,42,.05);
        color:var(--tblr-body-color);
    }

    .record-kpi-value{
        font-size:1.12rem;
        font-weight:700;
        color:var(--tblr-body-color);
        line-height:1.15;
    }

    .record-kpi-sub{
        font-size:.83rem;
        color:var(--tblr-secondary);
        margin-top:.18rem;
    }

    .record-info-grid{
        display:grid;
        grid-template-columns:repeat(4,minmax(0,1fr));
        gap:.75rem;
    }

    .record-info{
        border:1px solid rgba(15,23,42,.07);
        border-radius:18px;
        padding:.88rem .95rem;
        background:rgba(15,23,42,.015);
    }

    .record-info-label{
        font-size:.76rem;
        color:var(--tblr-secondary);
        text-transform:uppercase;
        letter-spacing:.05em;
        margin-bottom:.25rem;
    }

    .record-info-value{
        font-size:.96rem;
        font-weight:600;
        color:var(--tblr-body-color);
        line-height:1.3;
        word-break:break-word;
    }

    .record-section-title{
        margin:0;
        font-size:1.02rem;
        font-weight:700;
        display:flex;
        align-items:center;
        gap:.55rem;
    }

    .record-section-sub{
        margin-top:.3rem;
        color:var(--tblr-secondary);
        font-size:.88rem;
    }

    .record-stage-list{
        display:flex;
        flex-direction:column;
        gap:.95rem;
    }

    .record-stage{
        border:1px solid rgba(15,23,42,.07);
        border-radius:22px;
        background:rgba(15,23,42,.015);
        overflow:hidden;
    }

    .record-stage-head{
        display:flex;
        align-items:flex-start;
        justify-content:space-between;
        gap:1rem;
        flex-wrap:wrap;
        padding:1rem 1rem .85rem;
        border-bottom:1px solid rgba(15,23,42,.05);
        background:linear-gradient(180deg, rgba(255,255,255,.7), rgba(255,255,255,0));
    }

    .record-stage-title{
        margin:0;
        font-size:1rem;
        font-weight:700;
    }

    .record-stage-sub{
        margin-top:.24rem;
        color:var(--tblr-secondary);
        font-size:.84rem;
    }

    .record-stage-badges{
        display:flex;
        flex-wrap:wrap;
        gap:.45rem;
    }

    .record-stage-body{
        padding:1rem;
    }

    .record-mini-grid{
        display:grid;
        grid-template-columns:repeat(4,minmax(0,1fr));
        gap:.7rem;
        margin-bottom:.9rem;
    }

    .record-mini{
        border:1px solid rgba(15,23,42,.06);
        border-radius:16px;
        background:#fff;
        padding:.78rem .82rem;
    }

    .record-mini-label{
        font-size:.72rem;
        text-transform:uppercase;
        letter-spacing:.04em;
        color:var(--tblr-secondary);
        margin-bottom:.18rem;
    }

    .record-mini-value{
        font-size:.92rem;
        font-weight:600;
        color:var(--tblr-body-color);
    }

    .record-subblock{
        border-top:1px dashed rgba(15,23,42,.10);
        padding-top:.9rem;
        margin-top:.9rem;
    }

    .record-subblock:first-child{
        border-top:0;
        margin-top:0;
        padding-top:0;
    }

    .record-subblock-title{
        font-size:.9rem;
        font-weight:700;
        margin-bottom:.55rem;
    }

    .record-list{
        display:flex;
        flex-direction:column;
        gap:.6rem;
    }

    .record-row{
        display:flex;
        justify-content:space-between;
        align-items:flex-start;
        gap:1rem;
        padding:.8rem .9rem;
        border:1px solid rgba(15,23,42,.06);
        border-radius:16px;
        background:#fff;
    }

    .record-row-main{
        min-width:0;
    }

    .record-row-title{
        font-weight:600;
        color:var(--tblr-body-color);
        word-break:break-word;
    }

    .record-row-meta{
        font-size:.83rem;
        color:var(--tblr-secondary);
        margin-top:.16rem;
        word-break:break-word;
    }

    .record-row-actions{
        display:flex;
        gap:.45rem;
        flex-wrap:wrap;
        justify-content:flex-end;
    }

    .record-empty{
        padding:.95rem 1rem;
        border:1px dashed rgba(15,23,42,.12);
        border-radius:18px;
        color:var(--tblr-secondary);
        background:rgba(15,23,42,.015);
        font-size:.9rem;
    }

    .record-timeline{
        display:flex;
        flex-direction:column;
        gap:.75rem;
    }

    .record-timeline-item{
        position:relative;
        border:1px solid rgba(15,23,42,.06);
        border-radius:18px;
        background:#fff;
        padding:.95rem 1rem .95rem 1rem;
    }

    .record-timeline-head{
        display:flex;
        align-items:flex-start;
        justify-content:space-between;
        gap:.9rem;
        flex-wrap:wrap;
    }

    .record-timeline-title{
        font-size:.95rem;
        font-weight:700;
        color:var(--tblr-body-color);
    }

    .record-timeline-meta{
        font-size:.82rem;
        color:var(--tblr-secondary);
        margin-top:.16rem;
    }

    .record-timeline-notes{
        margin-top:.45rem;
        color:var(--tblr-body-color);
        font-size:.92rem;
        white-space:pre-line;
    }

    @media print{
        .record-actions,
        .navbar,
        .page-header,
        .btn,
        .record-row-actions{
            display:none !important;
        }

        .record-shell{
            gap:.6rem;
        }

        .record-hero,
        .record-card,
        .record-stage,
        .record-row,
        .record-timeline-item,
        .record-kpi,
        .record-info,
        .record-mini{
            box-shadow:none !important;
            break-inside:avoid;
        }

        body{
            background:#fff !important;
        }
    }

    @media (max-width: 1199.98px){
        .record-kpi-grid{
            grid-template-columns:repeat(3,minmax(0,1fr));
        }

        .record-info-grid{
            grid-template-columns:repeat(2,minmax(0,1fr));
        }

        .record-mini-grid{
            grid-template-columns:repeat(2,minmax(0,1fr));
        }
    }

    @media (max-width: 767.98px){
        .record-kpi-grid,
        .record-info-grid,
        .record-mini-grid{
            grid-template-columns:1fr;
        }

        .record-actions{
            justify-content:flex-start;
        }

        .record-row{
            flex-direction:column;
        }

        .record-row-actions{
            width:100%;
            justify-content:flex-start;
        }
    }
</style>