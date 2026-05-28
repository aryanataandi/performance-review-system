import './bootstrap';

import Chart from 'chart.js/auto';
import {
    BriefcaseBusiness,
    Building2,
    CalendarDays,
    ClipboardCheck,
    Cuboid,
    CupSoda,
    LayoutDashboard,
    LogOut,
    MessageSquareText,
    Network,
    Percent,
    SlidersHorizontal,
    Star,
    TriangleAlert,
    UserRound,
    UsersRound,
    Cog,
    createIcons,
} from 'lucide';

window.Chart = Chart;

window.renderLucideIcons = () => {
    createIcons({
        icons: {
            BriefcaseBusiness,
            Building2,
            CalendarDays,
            ClipboardCheck,
            Cuboid,
            CupSoda,
            LayoutDashboard,
            LogOut,
            MessageSquareText,
            Network,
            Percent,
            SlidersHorizontal,
            Star,
            TriangleAlert,
            UserRound,
            UsersRound,
            Cog,
        },
        attrs: {
            'stroke-width': 1.8,
        },
    });
};

document.addEventListener('DOMContentLoaded', window.renderLucideIcons);
document.addEventListener('livewire:navigated', window.renderLucideIcons);
