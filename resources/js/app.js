import Alpine from 'alpinejs';
import {
    createIcons, ArrowDown, ArrowLeft, ArrowUp, ArrowUpDown, Ban, BookOpen, CalendarClock, ChartColumn, Check,
    ChevronDown, ChevronLeft, ChevronRight, CircleAlert, CircleCheck, Clock, Download, Eye, FileDown, FileSpreadsheet,
    FileText, Flame, Funnel, Globe, GraduationCap, House, Info, Keyboard, Languages, LayoutDashboard, Library, LockOpen,
    LogIn, LogOut, Menu, Pencil, Play, Plus, RotateCcw, Search, Shield, Tags, Target, Trash2, Upload, User, UserPlus,
    Users, Volume2, X,
} from 'lucide';
import { initCharts } from './charts';
import study from './study';

// Иконки Lucide: элементы <i data-lucide="..."> заменяются на SVG
const icons = {
    ArrowDown, ArrowLeft, ArrowUp, ArrowUpDown, Ban, BookOpen, CalendarClock, ChartColumn, Check, ChevronDown, ChevronLeft,
    ChevronRight, CircleAlert, CircleCheck, Clock, Download, Eye, FileDown, FileSpreadsheet, FileText, Flame, Funnel, Globe,
    GraduationCap, House, Info, Keyboard, Languages, LayoutDashboard, Library, LockOpen, LogIn, LogOut, Menu, Pencil, Play,
    Plus, RotateCcw, Search, Shield, Tags, Target, Trash2, Upload, User, UserPlus, Users, Volume2, X,
};
createIcons({ icons, attrs: { 'stroke-width': 1.75 } });

initCharts();

window.Alpine = Alpine;
Alpine.data('study', study);
Alpine.start();
