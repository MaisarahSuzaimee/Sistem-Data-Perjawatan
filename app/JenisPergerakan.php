<?php

namespace App;

enum JenisPergerakan: int
{
    case PERTUKARAN_DALAMAN = 1;
    case PERTUKARAN_LUARAN = 2;
    case PENAMATAN_PERKHIDMATAN = 3;
}
