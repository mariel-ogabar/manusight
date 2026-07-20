<?php

namespace App\Enums;

enum ManuscriptStatus: string
{
    case SUBMISSION = 'submission';
    case EDITORIAL_ASSESSMENT = 'editorial_assessment';
    case PEER_REVIEW = 'peer_review';
    case REVISION = 'revision';
    case COPYEDITING = 'copyediting';
    case PRODUCTION = 'production';
    case PUBLICATION = 'publication';
}