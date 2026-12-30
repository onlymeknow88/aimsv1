import './dashboard-widgets.css';

import { DashboardFilterProvider, useDashboardFilter } from '@/Context/DashboardFilterContext';

import CalendarOfEventStats from './Partials/Widget/CalendarOfEventStats';
import CsmsWidget from './Partials/Widget/CSMS';
import DashboardLayout from '@/Layouts/DashboardLayout';
import DocumentSystemWidget from './Partials/Widget/DocumentSystem/DocumentSystemWidget';
import FieldLeadership from './Partials/Widget/FieldLeadership';
import FilterModal from './Partials/FilterModal';
import { Head } from '@inertiajs/react';
import HealthPerformanceWidget from './Partials/Widget/HealthPerformanceWidget';
import IncidentNotificationWidget from './Partials/Widget/IncidentNotification';
import NewsUpdate from './Partials/Widget/NewsUpdate';
import ProductionWidgets from './Partials/Widget/Production/ProductionWidgets';
import React from 'react';
import RunningNotification from '@DS/Components/RunningNotification';
import SafetyKPI from './Partials/Widget/SafetyKPI';
import SafetyPerformanceWidget from './Partials/Widget/SafetyPerformanceWidget';
import SlideShow from './Partials/Widget/SlideShow';
import useDashboard from './Hooks/useDashboard';

export default function Dashboard({ coeEvents: initialEvents = [], slideshows: initialSlideshows = [], widgetSettings = {} }) {
    return (
        <DashboardFilterProvider>
            <DashboardInner
                initialEvents={initialEvents}
                initialSlideshows={initialSlideshows}
                widgetSettings={widgetSettings}
            />
        </DashboardFilterProvider>
    );
}

function DashboardInner({ initialEvents, initialSlideshows, widgetSettings }) {
    const { filters, setFilterModalOpen } = useDashboardFilter();
    const {
        activeSlide,
        setActiveSlide,
        previewVideo,
        setPreviewVideo,
        coeEvents,
        slides,
        currentSlide,
        nextSlide,
        prevSlide,
        loading,
        generalStats,
        newsItems,
        coeStats,
    } = useDashboard(initialEvents, initialSlideshows, filters);

    const isVisible = (key) => widgetSettings[key] !== "false";

    return (
        <DashboardLayout onFilterOpen={() => setFilterModalOpen(true)}>
            <Head title="AIMS Dashboard" />
            <h1 className="sr-only">Dashboard AIMS — Integrated Management System</h1>
            <FilterModal />

            <RunningNotification />

            {/* Section 1: KPI Cards — Safety KPI (Project to Date, Manhours, Day After Last LTI, Manpower) */}
            {isVisible('widget_safety_kpi') && (
                <SafetyKPI generalStats={generalStats} loading={loading} />
            )}

            {/* Section: Safety & Health Performance — masing-masing 1 baris penuh (tidak 1 row berdampingan) */}
            {(isVisible('widget_safety_performance_chart') || isVisible('widget_health_performance_chart')) && (
                <div
                    className="performance-grid"
                    style={{
                        gridTemplateColumns: '1fr',
                    }}
                >
                    {isVisible('widget_safety_performance_chart') && (
                        <SafetyPerformanceWidget filters={filters} />
                    )}
                    {isVisible('widget_health_performance_chart') && (
                        <HealthPerformanceWidget filters={filters} />
                    )}
                </div>
            )}

            {/* Section 2: Hero Area (SlideShow & News & Update 1 row) */}
            {(isVisible('widget_video_slide') || isVisible('widget_news_update')) && (
                <div
                    className="dashboard-grid-hero"
                    style={{
                        gridTemplateColumns:
                            isVisible('widget_video_slide') && isVisible('widget_news_update')
                                ? undefined
                                : '1fr',
                    }}
                >
                    {/* Welcome Banner Slideshow Container */}
                    {isVisible('widget_video_slide') && (
                        <SlideShow
                            loading={loading}
                            currentSlide={currentSlide}
                            slides={slides}
                            activeSlide={activeSlide}
                            setActiveSlide={setActiveSlide}
                            prevSlide={prevSlide}
                            nextSlide={nextSlide}
                            setPreviewVideo={setPreviewVideo}
                        />
                    )}

                    {/* News & Update Widget */}
                    {isVisible('widget_news_update') && (
                        <NewsUpdate newsItems={newsItems} loading={loading} />
                    )}
                </div>
            )}

            {/* Section 3: Calendar of Event */}
            {(isVisible('widget_calendar_of_event_list') || isVisible('widget_calendar')) && (
                <CalendarOfEventStats loading={loading} coeEvents={coeEvents} />
            )}

            {/* Section 4: Document System Widget */}
            {isVisible('widget_ds') && (
                <DocumentSystemWidget filters={filters} />
            )}

            {/* Section 5: Field Leadership Widget */}
            {isVisible('widget_fls') && (
                <FieldLeadership
                    filters={filters}
                    onFilterOpen={() => setFilterModalOpen(true)}
                />
            )}

            {/* Section 6: CSMS Widget */}
            {isVisible('widget_csms') && (
                <CsmsWidget filters={filters} />
            )}

            {/* Section 7: Incident Notification Widget */}
            {isVisible('widget_incident_notification') && (
                <IncidentNotificationWidget filters={filters} />
            )}

            {/* Section 8 & 9: Production MTD + YTD — berbagi satu fetch */}
            {(isVisible('widget_production_mtd') || isVisible('widget_production_ytd_chart')) && (
                <ProductionWidgets
                    filters={filters}
                    showMtd={isVisible('widget_production_mtd')}
                    showYtd={isVisible('widget_production_ytd_chart')}
                />
            )}

        </DashboardLayout>
    );
}
