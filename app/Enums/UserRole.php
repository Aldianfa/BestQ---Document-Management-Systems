<?php

namespace App\Enums;

enum UserRole: string
{
    case ConsultantAdmin = 'consultant_admin';
    case Consultant = 'consultant';
    case OrganizationAdmin = 'organization_admin';
    case DepartmentPic = 'department_pic';

    /**
     * Get label for display.
     */
    public function label(): string
    {
        return match ($this) {
            self::ConsultantAdmin => 'Consultant Admin',
            self::Consultant => 'Consultant',
            self::OrganizationAdmin => 'Organization Admin',
            self::DepartmentPic => 'Department PIC',
        };
    }
}
